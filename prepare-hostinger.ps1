$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$frontend = Join-Path $root "frontend"
$backend = Join-Path $root "backend"
$package = Join-Path $root "hostinger-package"
$app = Join-Path $package "internship-hub"
$web = Join-Path $package "public_html"

Write-Host "Building the React site..."
Push-Location $frontend
npm run build
if (-not (Test-Path "dist\index.html")) { throw "Frontend build did not create dist\index.html" }
Pop-Location

$public = Join-Path $backend "public"
if (Test-Path (Join-Path $public "assets")) { Remove-Item (Join-Path $public "assets") -Recurse -Force }
New-Item -ItemType Directory -Path (Join-Path $public "assets") -Force | Out-Null
Copy-Item "$frontend\dist\assets\*" (Join-Path $public "assets") -Recurse -Force
Copy-Item "$frontend\dist\index.html" (Join-Path $public "spa.html") -Force
Copy-Item "$frontend\dist\favicon.svg" (Join-Path $public "favicon.svg") -Force
Copy-Item "$frontend\dist\robots.txt" (Join-Path $public "robots.txt") -Force
Copy-Item "$frontend\dist\sitemap.xml" (Join-Path $public "sitemap.xml") -Force

if (Test-Path $package) { Remove-Item $package -Recurse -Force }
New-Item -ItemType Directory -Path $app -Force | Out-Null

Write-Host "Copying Laravel into hostinger-package\internship-hub ..."
& robocopy $backend $app /E /NFL /NDL /NJH /NJS /XD "storage\logs" "storage\framework\cache" "storage\framework\sessions" "storage\framework\views" "tests" /XF ".env" ".phpunit.result.cache" | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed with code $LASTEXITCODE" }

foreach ($dir in @(
    "storage\logs",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\views",
    "storage\app\public",
    "bootstrap\cache"
)) {
    $path = Join-Path $app $dir
    New-Item -ItemType Directory -Path $path -Force | Out-Null
    New-Item -ItemType File -Path (Join-Path $path ".gitkeep") -Force | Out-Null
}

Copy-Item (Join-Path $backend ".env.hostinger") (Join-Path $app ".env") -Force

Write-Host "Preparing public_html for the domain root..."
& robocopy (Join-Path $app "public") $web /E /NFL /NDL /NJH /NJS | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy public_html failed with code $LASTEXITCODE" }

$index = Get-Content (Join-Path $web "index.php") -Raw
$index = $index.Replace("__DIR__.'/../storage", "__DIR__.'/internship-hub/storage")
$index = $index.Replace("__DIR__.'/../vendor", "__DIR__.'/internship-hub/vendor")
$index = $index.Replace("__DIR__.'/../bootstrap", "__DIR__.'/internship-hub/bootstrap")
$utf8 = New-Object System.Text.UTF8Encoding $false
[System.IO.File]::WriteAllText((Join-Path $web "index.php"), $index.TrimStart([char]0xFEFF), $utf8)

Write-Host "Package ready at $package"
