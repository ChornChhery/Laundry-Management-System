<#
  Jamoon Laundry - updater (v2, v3, ...)
  ---------------------------------------------------------------
  1. Backs up D:\Laundry-Management-System (full copy, images included)
  2. Copies the v2 code from the zip over it (your images, uploads and .freebuff stay)
  3. Rebuilds Docker and runs the database migration (keeps your data)

  Usage (put this file and the zip in the same folder, e.g. D:\):
     powershell -ExecutionPolicy Bypass -File .\update-jamoon.ps1

  Options:
     -ProjectPath D:\Laundry-Management-System   (default)
     -ZipPath     .\Laundry-Management-System-v2.zip
     -ResetDatabase   wipe the Docker DB volume and re-import jamoon_laundry.sql (demo data)
     -SkipDocker      only update files
#>
param(
    [string]$ProjectPath = 'D:\Laundry-Management-System',
    [string]$ZipPath = '',
    [switch]$ResetDatabase,
    [switch]$SkipDocker
)

$ErrorActionPreference = 'Stop'

function Step($text) { Write-Host "`n==> $text" -ForegroundColor Cyan }
function Ok($text)   { Write-Host "    $text" -ForegroundColor Green }
function Warn($text) { Write-Host "    $text" -ForegroundColor Yellow }

# --- Checks -------------------------------------------------------------------
Step 'Checking paths'
if (-not $ZipPath) {
    # Use the newest Laundry-Management-System-v*.zip next to this script (handles "v3 (1).zip" too)
    $latest = Get-ChildItem -Path $PSScriptRoot -Filter 'Laundry-Management-System-v*.zip' |
        Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if ($latest) { $ZipPath = $latest.FullName }
}
if (-not (Test-Path $ProjectPath)) { throw "Project folder not found: $ProjectPath" }
if (-not $ZipPath -or -not (Test-Path $ZipPath)) { throw "Zip not found: $ZipPath  (put it next to this script or pass -ZipPath)" }
$ProjectPath = (Resolve-Path $ProjectPath).Path
$ZipPath     = (Resolve-Path $ZipPath).Path
Ok "Project: $ProjectPath"
Ok "Zip:     $ZipPath"

# --- 1. Backup ----------------------------------------------------------------
$stamp  = Get-Date -Format 'yyyyMMdd-HHmmss'
$backup = "$ProjectPath-backup-$stamp"
Step "Backing up to $backup"
robocopy $ProjectPath $backup /E /R:1 /W:1 /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Backup failed (robocopy exit code $LASTEXITCODE)" }
Ok 'Backup done'

# --- 2. Extract and copy new code -----------------------------------------------
$temp = Join-Path $env:TEMP "jamoon-v2-$stamp"
Step 'Extracting zip'
Expand-Archive -Path $ZipPath -DestinationPath $temp -Force

# The zip may contain a top folder; find the folder that has app\ and public\
$source = $temp
if (-not (Test-Path (Join-Path $source 'app'))) {
    $inner = Get-ChildItem $temp -Directory | Where-Object { Test-Path (Join-Path $_.FullName 'app') } | Select-Object -First 1
    if (-not $inner) { throw 'Could not find the app folder inside the zip' }
    $source = $inner.FullName
}

Step 'Copying v2 code into the project (overwrite code, keep images/uploads)'
# /E copies subfolders, no /PURGE so nothing of yours is deleted
robocopy $source $ProjectPath /E /R:1 /W:1 /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Copy failed (robocopy exit code $LASTEXITCODE). Your backup is at $backup" }
Remove-Item $temp -Recurse -Force
Ok 'Files updated'

# Make sure upload folders exist
foreach ($dir in 'public\assets\images\machines', 'public\assets\images\profiles') {
    $full = Join-Path $ProjectPath $dir
    if (-not (Test-Path $full)) { New-Item -ItemType Directory -Path $full | Out-Null }
}

if ($SkipDocker) {
    Warn 'Skipped Docker. Run later:  docker compose up -d --build ; docker compose exec web php bin/migrate.php'
    exit 0
}

# --- 3. Docker + migration -------------------------------------------------------
Step 'Checking Docker'
docker info *> $null
if ($LASTEXITCODE -ne 0) { throw 'Docker Desktop is not running. Start it, then run this script again with -SkipDocker removed.' }

Push-Location $ProjectPath
try {
    if ($ResetDatabase) {
        Step 'Resetting database volume (fresh import of jamoon_laundry.sql)'
        docker compose down -v
    }

    Step 'Building and starting containers'
    docker compose up -d --build
    if ($LASTEXITCODE -ne 0) { throw 'docker compose up failed' }

    Step 'Waiting for the web container'
    $ready = $false
    for ($i = 0; $i -lt 40; $i++) {
        docker compose exec -T web php -r "exit(0);" *> $null
        if ($LASTEXITCODE -eq 0) { $ready = $true; break }
        Start-Sleep -Seconds 3
    }
    if (-not $ready) { throw 'Web container did not start. Check: docker compose logs web db' }

    Step 'Running database migration'
    $migrated = $false
    for ($i = 0; $i -lt 10; $i++) {
        docker compose exec -T web php bin/migrate.php
        if ($LASTEXITCODE -eq 0) { $migrated = $true; break }
        Warn 'Database not ready yet, retrying in 5 seconds...'
        Start-Sleep -Seconds 5
    }
    if (-not $migrated) { throw 'Migration failed. Check: docker compose logs db' }
}
finally {
    Pop-Location
}

Step 'Done'
Ok 'Open http://localhost:8000'
Ok 'Admin:  admin@jamoon / jamoon&@jamoon   (change it on the Profile page)'
Ok 'User:   user@test / password'
Ok "Backup: $backup"
Ok 'Tip: press Ctrl + F5 in the browser to load the new design'
Write-Host ''
