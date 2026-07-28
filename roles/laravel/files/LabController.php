<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LabController extends Controller
{
    private const EXPERIMENTS_FILE = 'app/experiments.json';
    private const UPLOADS_DIRECTORY = 'app/uploads';

    public function home()
    {
        return response()->json([
            'application' => 'ResearchLab',
            'status' => 'online',
            'endpoints' => [
                'GET /login',
                'POST /login',
                'POST /logout',
                'GET /dashboard',
                'GET /experiments',
                'GET /experiments/{id}',
                'POST /experiments',
                'POST /upload',
                'GET /uploads/{file}',
                'GET /api/status',
                'GET /api/v1/debug',
            ],
        ]);
    }

    public function loginForm()
    {
        return response(
            '<form method="POST" action="/login">' .
            csrf_field() .
            '<label>Username <input name="username"></label><br>' .
            '<label>Password <input type="password" name="password"></label><br>' .
            '<button type="submit">Login</button>' .
            '</form>',
            200,
            ['Content-Type' => 'text/html']
        );
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $expectedUsername = config('researchlab.username');
        $expectedPassword = config('researchlab.password');

        if (
            !hash_equals($expectedUsername, $credentials['username']) ||
            !hash_equals($expectedPassword, $credentials['password'])
        ) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $request->session()->regenerate();
        $request->session()->put('researchlab_authenticated', true);
        $request->session()->put('researchlab_username', $credentials['username']);

        return response()->json([
            'message' => 'Authentication successful',
            'username' => $credentials['username'],
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logged out',
        ]);
    }

    public function dashboard(Request $request)
    {
        $experiments = $this->readExperiments();

        return response()->json([
            'application' => 'ResearchLab',
            'username' => $request->session()->get('researchlab_username'),
            'experiment_count' => count($experiments),
            'upload_count' => count($this->listUploads()),
        ]);
    }

    public function experiments()
    {
        return response()->json([
            'data' => array_values($this->readExperiments()),
        ]);
    }

    public function experiment(string $id)
    {
        $experiments = $this->readExperiments();

        if (!isset($experiments[$id])) {
            return response()->json([
                'message' => 'Experiment not found',
            ], 404);
        }

        return response()->json([
            'data' => $experiments[$id],
        ]);
    }

    public function createExperiment(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $experiments = $this->readExperiments();
        $id = (string) Str::uuid();

        $experiment = [
            'id' => $id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'created_at' => now()->toIso8601String(),
        ];

        $experiments[$id] = $experiment;
        $this->writeExperiments($experiments);

        return response()->json([
            'data' => $experiment,
        ], 201);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:txt,json,csv,log,pdf,png,jpg,jpeg',
            ],
        ]);

        $uploadedFile = $request->file('file');

        $safeName =
            Str::uuid()->toString() .
            '.' .
            strtolower($uploadedFile->getClientOriginalExtension());

        $uploadedFile->storeAs(
            self::UPLOADS_DIRECTORY,
            $safeName
        );

        return response()->json([
            'message' => 'File uploaded',
            'original_name' => $uploadedFile->getClientOriginalName(),
            'stored_name' => $safeName,
            'download_url' => url('/uploads/' . $safeName),
        ], 201);
    }

    public function download(string $file)
    {
        $safeName = basename($file);

        if ($safeName !== $file) {
            abort(400, 'Invalid filename');
        }

        $path = storage_path(self::UPLOADS_DIRECTORY . '/' . $safeName);

        if (!is_file($path)) {
            abort(404, 'File not found');
        }

        return response()->download($path);
    }

    public function status()
    {
        return response()->json([
            'service' => 'researchlab',
            'status' => 'ok',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function debug()
    {
        throw new \RuntimeException(
            'Intentional ResearchLab debug exception'
        );
    }

    private function readExperiments(): array
    {
        $path = storage_path(self::EXPERIMENTS_FILE);

        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode(
            File::get($path),
            true
        );

        return is_array($decoded) ? $decoded : [];
    }

    private function writeExperiments(array $experiments): void
    {
        $path = storage_path(self::EXPERIMENTS_FILE);

        File::put(
            $path,
            json_encode(
                $experiments,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            true
        );
    }

    private function listUploads(): array
    {
        $directory = storage_path(self::UPLOADS_DIRECTORY);

        if (!is_dir($directory)) {
            return [];
        }

        return array_values(array_filter(
            scandir($directory),
            static function ($item) {
                return $item !== '.' && $item !== '..';
            }
        ));
    }
}
