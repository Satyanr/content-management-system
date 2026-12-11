param(
    [string]$OutputDirectory = (Join-Path $PSScriptRoot 'dist'),
    [string]$SourceDirectory = (Join-Path $PSScriptRoot '..')
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
Push-Location $SourceDirectory
try {
    $root = (Get-Location).Path
    composer install --no-dev --prefer-dist --no-interaction --no-scripts
    if ($LASTEXITCODE -ne 0) { throw 'Composer build dependencies could not be installed' }
    $npm = if ($env:OS -eq 'Windows_NT') { 'npm.cmd' } else { 'npm' }
    & $npm ci --no-progress
    if ($LASTEXITCODE -ne 0) { throw 'npm ci failed' }
    & $npm run build
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath 'public/build/manifest.json')) { throw 'Production Vite build failed' }

    $paths = @(git ls-files --cached --others --exclude-standard -- .env.production.example app artisan bootstrap composer.json composer.lock config database lang public resources routes storage SECURITY.md deployment/nginx deployment/php docs/production-deployment.md docs/backup-restore.md docs/remote-demo-deployment.md docs/production-readiness-report.md docs/production-hardening-audit.md docs/security-testing.md)
    if ($LASTEXITCODE -ne 0) { throw 'Source inventory failed' }
    $paths += @(Get-ChildItem -File -Recurse -LiteralPath 'public/build' | ForEach-Object {
        $_.FullName.Substring($root.Length + 1).Replace('\', '/')
    })
    $paths = @($paths | Sort-Object -Unique)
    $required = @('.env.production.example', 'artisan', 'public/index.php', 'public/build/manifest.json', 'composer.lock')
    foreach ($file in $required) { if ($file -notin $paths) { throw "Required entry missing: $file" } }
    foreach ($file in $paths) {
        if ($file -ne '.env.production.example' -and $file -match '(^|/)(\.git(?:/|$)|node_modules/|vendor/|public/hot$|\.env(?:$|[.]))') {
            throw "Forbidden archive entry: $file"
        }
        if ($file -match '^(public/storage/|storage/(?!.*\.gitignore$)|bootstrap/cache/(?!\.gitignore$))|\.(sqlite3?|sql|log|pem|pfx|key)$') {
            throw "Forbidden archive entry: $file"
        }
        $item = Get-Item -Force -LiteralPath $file
        if ($item.PSIsContainer -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { throw "Unexpected archive source: $file" }
    }

    $output = New-Item -ItemType Directory -Path $OutputDirectory -Force
    $archive = Join-Path $output.FullName 'CMS-Production.zip'
    $staging = Join-Path $output.FullName ('cms-' + [guid]::NewGuid() + '.zip')
    $zip = [IO.Compression.ZipFile]::Open($staging, [IO.Compression.ZipArchiveMode]::Create)
    try {
        foreach ($file in $paths) {
            $entry = $zip.CreateEntry($file, [IO.Compression.CompressionLevel]::Optimal)
            $entry.LastWriteTime = [DateTimeOffset]::new(2000, 1, 1, 0, 0, 0, [TimeSpan]::Zero)
            $source = [IO.File]::OpenRead((Join-Path $root $file))
            try {
                $destination = $entry.Open()
                try { $source.CopyTo($destination) } finally { $destination.Dispose() }
            } finally { $source.Dispose() }
        }
    } finally { $zip.Dispose() }

    $zip = [IO.Compression.ZipFile]::OpenRead($staging)
    try {
        if (Compare-Object $paths @($zip.Entries.FullName)) { throw 'ZIP inventory differs from the approved source list' }
        foreach ($entry in $zip.Entries) {
            $stream = $entry.Open()
            try {
                if ((Get-FileHash -InputStream $stream).Hash -ne (Get-FileHash -LiteralPath $entry.FullName).Hash) {
                    throw "ZIP content verification failed: $($entry.FullName)"
                }
            } finally { $stream.Dispose() }
        }
    } finally { $zip.Dispose() }

    Move-Item -LiteralPath $staging -Destination $archive -Force
    $hash = (Get-FileHash -LiteralPath $archive).Hash.ToLowerInvariant()
    "$hash  CMS-Production.zip" | Set-Content -LiteralPath (Join-Path $output.FullName 'CMS-Production.zip.sha256') -Encoding ascii
    Get-Item -LiteralPath $archive
} finally { Pop-Location }
