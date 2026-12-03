param([Parameter(Mandatory=$true)][string]$ProjectPath)
$ErrorActionPreference = 'Stop'
$Source = $PSScriptRoot
$Target = (Resolve-Path -LiteralPath $ProjectPath).Path
if ($Target -eq $Source) { throw 'Extract the update into a different directory first.' }
if (!(Test-Path -LiteralPath (Join-Path $Target 'artisan')) -or !(Test-Path -LiteralPath (Join-Path $Target '.env'))) { throw 'Target must be the existing Laravel project containing artisan and .env.' }
$Files = @(Get-Content -LiteralPath (Join-Path $Source 'UI-UPDATE-FILES.txt') | Where-Object { $_.Trim() -ne '' })
foreach ($File in $Files) {
    if ($File -notmatch '^(app|bootstrap|config|database|public|resources|routes|tests)/[A-Za-z0-9_./-]+$' -or $File -match '(^|/)\.\.(/|$)' -or $File -match '(^|/)\.env($|\.)|\.sqlite|\.db$|^storage/|^vendor/') { throw "Unsafe update path: $File" }
    if (!(Test-Path -LiteralPath (Join-Path $Source $File) -PathType Leaf)) { throw "Missing source: $File" }
}
Write-Host 'Stop the server and back up the full existing project and its database first.' -ForegroundColor Yellow
if ((Read-Host 'Type YES after creating the backup') -cne 'YES') { throw 'Update cancelled; no files copied.' }
$Backup = Join-Path (Split-Path -Parent $Target) ((Split-Path -Leaf $Target) + '-ui-source-backup-' + (Get-Date -Format 'yyyyMMdd-HHmmss-fff'))
New-Item -ItemType Directory -Path $Backup | Out-Null
$NewFiles = @()
foreach ($File in $Files) {
    $Destination = Join-Path $Target $File
    if (Test-Path -LiteralPath $Destination -PathType Leaf) {
        $BackupFile = Join-Path $Backup $File
        New-Item -ItemType Directory -Path (Split-Path -Parent $BackupFile) -Force | Out-Null
        Copy-Item -LiteralPath $Destination -Destination $BackupFile -Force
    } else { $NewFiles += $File }
}
$Files | Set-Content -LiteralPath (Join-Path $Backup 'updated-files.txt') -Encoding UTF8
$NewFiles | Out-File -LiteralPath (Join-Path $Backup 'new-files.txt') -Encoding UTF8
foreach ($File in $Files) {
    $Destination = Join-Path $Target $File
    New-Item -ItemType Directory -Path (Split-Path -Parent $Destination) -Force | Out-Null
    Copy-Item -LiteralPath (Join-Path $Source $File) -Destination $Destination -Force
    if ((Get-FileHash -LiteralPath (Join-Path $Source $File)).Hash -ne (Get-FileHash -LiteralPath $Destination).Hash) { throw "Copy verification failed: $File" }
}
Write-Host "Updated $($Files.Count) source files. Original source backup: $Backup" -ForegroundColor Green
Write-Host 'No environment file or database was copied. Run config:clear, route:clear, view:clear, then php artisan test in the target project.'
