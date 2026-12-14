# Builds dist/AScoreHud.phar with the PHP binary on PATH.
param(
    [string]$Php = "php"
)

$ErrorActionPreference = "Stop"
& $Php -d phar.readonly=0 "$PSScriptRoot/build.php"
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
