$env:Path += ";C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64"
if (Test-Path var\pengajuan.json) { Remove-Item var\pengajuan.json }
Write-Host "Server berjalan di http://localhost:8000 (data direset). Tekan Ctrl+C untuk berhenti."
php -S localhost:8000 -t public public/index.php