# ResearchLab-Infrastructure
Виртуальная инфраструктура ResearchLab для проведения атак в рамках Red team.

## Инструкция по установке

На wsl (желательно ubuntu) клонируете репозиторий.
```
git clone https://github.com/Hyperslava/ResearchLab-Infrastructure.git
```
### Шаг 1. Установка и настройка Vagrant (На хост Windows)
На Windows создайте папку, в неё положите Vagrantfile, можно скопировать при помощи проводника из wsl.
Скачайте и запустите установщик: https://releases.hashicorp.com/vagrant/2.4.9/vagrant_2.4.9_windows_amd64.msi

Загрузите следующие образы (boxes), для каждого box нужна версия для vmware_desktop:
- bento/ubuntu-24.04
https://api.cloud.hashicorp.com/vagrant-archivist/v1/object/eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJrZXkiOiJiZW50by91YnVudHUtMjQuMDQvMjAyNTEwLjI2LjAvdm13YXJlX2Rlc2t0b3AvZWY0ZWMyNmItYjJjMC0xMWYwLTg1MTItZmU4MGY3NDEyMDk5IiwibW9kZSI6InIiLCJmaWxlbmFtZSI6InVidW50dS0yNC4wNF8yMDI1MTAuMjYuMF92bXdhcmVfZGVza3RvcF9hbWQ2NC5ib3gifQ.C55sH6ggKUSnNrXjVvcjCApVYD2ZEtDUaolY9-AlOYU
- kalilinux/rolling 
https://api.cloud.hashicorp.com/vagrant-archivist/v1/object/eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJrZXkiOiJrYWxpbGludXgvcm9sbGluZy8yMDI2LjIuMC92bXdhcmVfZGVza3RvcC85NWRjOTM2MS03NDc0LTExZjEtOTRjMS0yMjI3YmIzODc1NGUiLCJtb2RlIjoiciIsImZpbGVuYW1lIjoicm9sbGluZ18yMDI2LjIuMF92bXdhcmVfZGVza3RvcF9hbWQ2NC5ib3gifQ.M6OMRQASgFVzLPRQ8NoqFU5iz-1az99ooi55pfVCUgg
- stromweld/windows-2022
https://api.cloud.hashicorp.com/vagrant-archivist/v1/object/eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJrZXkiOiJzdHJvbXdlbGQvd2luZG93cy0yMDIyLzIwMjUxMS4yMS4wL3Ztd2FyZV9kZXNrdG9wLzczYmU3OWI0LWM2ZjMtMTFmMC04NTM5LTlhODQ2YzAwNWJkMiIsIm1vZGUiOiJyIiwiZmlsZW5hbWUiOiJ3aW5kb3dzLTIwMjJfMjAyNTExLjIxLjBfdm13YXJlX2Rlc2t0b3BfYW1kNjQuYm94In0.mCwbiD16fSNzUARz7-eKNf2Q0qfHfvA30z0XQOmLE6w

Через vagrant не получится загрузить, так как он недоступен в России, а настройки VPN он игнорирует.
Поэтому скачивайте вручную по ссылкам, переименовываете по удобству и кладёте в папку с Vagrantfile.

Далее в командной строке добавляете образы:
```
vagrant box add bento/ubuntu-24.04 <имя загруженного файла образа ubuntu>
vagrant box add kalilinux/rolling <имя загруженного файла образа kali>
vagrant box add stromweld/windows-2022 <имя загруженного файла образа winserver>
```
#### Установка провайдера vmware_desktop

Запустите установщик utilities/vagrant-vmware-utility_1.0.24_windows_amd64.msi

Если при запуске возникнет ошибка, что не найден Vmware, то запустите файл utilities/utility-fix.reg

Это файл реестра, он только добавит недостающие ключи реестра.

Дело в том, что новые версии Vmware не создают 32 битные ключи, только 64 битные, а vagrant проверяет наличие Vmware в системе по наличию 32 битных ключей в реестре (эвононокак).

Далее добавьте провайдер в vagrant:
```
vagrant plugin install vagrant-vmware-desktop
```
#### Настройка сети в Vmware
В Virtual Network Editor добавьте сеть Vmnet1 как host-only с сетью 10.0.1.0/24.
<img width="1180" height="1062" alt="image" src="https://github.com/user-attachments/assets/2618b990-b1ec-489c-b37e-5f8e8f2e436a" />

#### Запуск
Для запуска инфраструктуры введите команду:
```
vagrant up
```

#### Получить доступ через VMware
В VMware нажмите File -> Open... -> <путь к папке с Vagrantfile>/.vagrant/machines/<имя машины>/vmware_desktop/<единственная папка>/<файл с расширением vmx>
Это делается один раз, далее при каждом вводе vagrant up в VMware видно запуск машин.

#### Как остановить машины
Для этого введите:
```
vagrant halt
```
### Шаг 2. Настройка инфраструктуры при помощи Ansible.

На wsl установите ansible:
```
sudo apt install ansible sshpass python3-pip -y
```
Скопируйте SSH-ключ:
```
cp /mnt/c/<путь к папке с Vagrantfile>/.vagrant/machines/researchlab/vmware_desktop/private_key ~/.ssh/researchlab
chmod 600 ~/.ssh/researchlab
```
Аналогично с Kali.
Запустите playbook:
```
ansible-playbook playbooks/site.yml
```
В результате на тачку с ubuntu server установится nginx и поднимется веб-приложение.
