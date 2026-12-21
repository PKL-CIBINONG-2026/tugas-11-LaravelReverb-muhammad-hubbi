param(
    [switch] $SeedMock,
    [switch] $Fresh,
    [switch] $SkipBuild
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

function Invoke-CheckedCommand {
    param([Parameter(Mandatory = $true)][string] $File, [string[]] $Arguments = @())

    & $File @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "Command failed ($LASTEXITCODE): $File $($Arguments -join ' ')"
    }
}

if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
}

if (-not (Test-Path 'database/database.sqlite') -and (Select-String -Path '.env' -Pattern '^DB_CONNECTION=sqlite$' -Quiet)) {
    New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null
}

if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=base64:.+' -Quiet)) {
    Invoke-CheckedCommand 'php' @('artisan', 'key:generate', '--force', '--no-interaction')
}

if (-not (Test-Path 'vendor/autoload.php')) {
    Invoke-CheckedCommand 'composer' @('install', '--no-interaction')
}

if (-not (Test-Path 'node_modules')) {
    Invoke-CheckedCommand 'npm' @('install', '--ignore-scripts')
}

if ($Fresh) {
    Invoke-CheckedCommand 'php' @('artisan', 'migrate:fresh', '--seed', '--force', '--no-interaction')
} else {
    Invoke-CheckedCommand 'php' @('artisan', 'migrate', '--force', '--no-interaction')
    Invoke-CheckedCommand 'php' @('artisan', 'db:seed', '--force', '--no-interaction')
}

if ($SeedMock) {
    Invoke-CheckedCommand 'php' @('artisan', 'db:seed', '--class=ChatMockSeeder', '--force', '--no-interaction')
}

if (-not $SkipBuild) {
    Invoke-CheckedCommand 'npm' @('run', 'build')
}

Write-Host 'Starting Laravel development server and Vite. Press Ctrl+C to stop.'
Invoke-CheckedCommand 'composer' @('run', 'dev')
