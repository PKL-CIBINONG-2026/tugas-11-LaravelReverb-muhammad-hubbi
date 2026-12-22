$ErrorActionPreference = 'Stop'

Set-Location $PSScriptRoot

if (-not (Test-Path '.env')) {
    Write-Error 'File .env belum ada. Salin .env.example menjadi .env dan atur konfigurasi dulu.'
}

if (-not (Test-Path 'vendor/autoload.php')) {
    Write-Error 'Dependency PHP belum terpasang. Jalankan composer install terlebih dahulu.'
}

if (-not (Test-Path 'node_modules/.bin/vite.cmd')) {
    Write-Error 'Dependency JavaScript belum terpasang. Jalankan npm install terlebih dahulu.'
}

$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) {
    Write-Error 'Pastikan PHP dan Node.js/npm tersedia di PATH.'
}
$npm = Get-Command npm.cmd -ErrorAction SilentlyContinue
if (-not $npm) {
    $npm = Get-Command npm -ErrorAction SilentlyContinue
}
if (-not $npm) {
    Write-Error 'Pastikan npm tersedia di PATH.'
}

$reverbPort = '8080'
$reverbPortLine = Get-Content '.env' | Where-Object { $_ -match '^REVERB_PORT=' } | Select-Object -First 1
if ($reverbPortLine -match '^REVERB_PORT="?(\d+)"?$') {
    $reverbPort = $Matches[1]
}

Write-Host 'Menjalankan Laravel, Vite, Reverb, queue worker, dan scheduler. Tekan Ctrl+C untuk menghentikan semuanya.' -ForegroundColor Cyan

$processes = @()
try {
    $processes += Start-Process -FilePath $php.Source -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', '--port=8000') -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow
    $processes += Start-Process -FilePath $php.Source -ArgumentList @('artisan', 'reverb:start', '--host=127.0.0.1', "--port=$reverbPort") -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow
    $processes += Start-Process -FilePath $php.Source -ArgumentList @('artisan', 'queue:work', '--tries=3', '--timeout=60') -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow
    $processes += Start-Process -FilePath $php.Source -ArgumentList @('artisan', 'schedule:work') -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow
    $processes += Start-Process -FilePath $npm.Source -ArgumentList @('run', 'dev', '--', '--host', '127.0.0.1') -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow

    Write-Host 'Web:    http://127.0.0.1:8000' -ForegroundColor Green
    Write-Host "Reverb: ws://127.0.0.1:$reverbPort" -ForegroundColor Green
    Write-Host 'Queue dan scheduler: aktif' -ForegroundColor Green
    Write-Host 'Jangan tutup jendela ini selama aplikasi dipakai.' -ForegroundColor Yellow

    while ($processes.Where({ -not $_.HasExited }).Count -eq $processes.Count) {
        Start-Sleep -Seconds 1
    }

    Write-Error 'Salah satu proses berhenti. Periksa pesan error di atas.'
}
finally {
    foreach ($process in $processes) {
        if (-not $process.HasExited) {
            Stop-Process -Id $process.Id -Force -ErrorAction SilentlyContinue
        }
    }
}
