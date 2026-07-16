from pathlib import Path
import socket
import sys

from fastapi import FastAPI, UploadFile, File
from fastapi.responses import HTMLResponse
from fastapi.staticfiles import StaticFiles

UPLOAD_DIR = Path("/opt/researchlab/uploads")
UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

app = FastAPI(
    title="ResearchLab",
    version="1.0.0"
)

app.mount("/uploads", StaticFiles(directory=UPLOAD_DIR), name="uploads")


@app.get("/", response_class=HTMLResponse)
async def index():

    files = sorted(UPLOAD_DIR.iterdir())

    html = """
    <!DOCTYPE html>

    <html>

    <head>
        <title>ResearchLab</title>
    </head>

    <body>

        <h1>ResearchLab</h1>

        <p>Experimental upload portal</p>

        <h2>Upload experiment</h2>

        <form action="/upload" method="post" enctype="multipart/form-data">

            <input type="file" name="experiment">

            <input type="submit" value="Upload">

        </form>

        <h2>Experiments</h2>

        <ul>
    """

    for f in files:
        html += f'<li><a href="/uploads/{f.name}">{f.name}</a></li>'

    html += """
        </ul>

    </body>

    </html>
    """

    return html


@app.post("/upload")
async def upload(experiment: UploadFile = File(...)):

    destination = UPLOAD_DIR / experiment.filename

    with open(destination, "wb") as f:
        f.write(await experiment.read())

    return {
        "status": "ok",
        "filename": experiment.filename
    }


@app.get("/experiments")
async def experiments():

    return [
        f.name
        for f in sorted(UPLOAD_DIR.iterdir())
    ]


@app.get("/api/v1/debug")
async def debug():

    return {
        "hostname": socket.gethostname(),
        "python": sys.version,
        "cwd": str(Path.cwd())
    }


@app.get("/health")
async def health():

    return {
        "status": "ok"
    }
