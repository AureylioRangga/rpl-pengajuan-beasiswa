$env:Path += ";C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64"
if (Test-Path var\pengajuan.json) { Remove-Item var\pengajuan.json }
if (Test-Path var\akun.json) { Remove-Item var\akun.json }
if (Test-Path var\berkas) { Remove-Item var\berkas -Recurse }
Write-Host "Server berjalan di http://localhost:8000 (data direset). Tekan Ctrl+C untuk berhenti."
php -d upload_max_filesize=2M -d post_max_size=8M -S localhost:8000 -t public public/index.php
