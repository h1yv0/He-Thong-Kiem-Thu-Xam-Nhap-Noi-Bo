$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$envPath = Join-Path (Get-Location) '.env'
$utf8 = New-Object Text.UTF8Encoding($false)

function New-RandomBytes([int]$Length) {
    $bytes = New-Object byte[] $Length
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return ,$bytes
}

if (Test-Path -LiteralPath $envPath) {
    $content = [IO.File]::ReadAllText($envPath)
    $keyLine = [regex]::new('(?m)^[ \t]*EVIDENCE_ENCRYPTION_KEY[ \t]*=[ \t]*([^\r\n]*)')
    $existingKeys = $keyLine.Matches($content)
    if ($existingKeys.Count -gt 1) {
        throw 'Keep only one EVIDENCE_ENCRYPTION_KEY entry in .env.'
    }
    if ($existingKeys.Count -eq 1 -and $existingKeys[0].Groups[1].Value.Trim()) {
        Write-Host '.env already has an evidence key; keeping existing settings.'
        exit 0
    }

    $keySetting = 'EVIDENCE_ENCRYPTION_KEY=' + [Convert]::ToBase64String((New-RandomBytes 32))
    if ($existingKeys.Count -eq 1) {
        $content = $keyLine.Replace($content, $keySetting, 1)
    } else {
        if ($content.Length -gt 0 -and !$content.EndsWith("`n")) { $content += "`n" }
        $content += $keySetting + "`n"
    }
    [IO.File]::WriteAllText($envPath, $content, $utf8)
    Write-Host 'Added the evidence encryption key to .env; database credentials kept.'
    exit 0
}

$saPassword = 'Pt!9' + [BitConverter]::ToString((New-RandomBytes 24)).Replace('-', '')
$appPassword = 'Pt!9' + [BitConverter]::ToString((New-RandomBytes 24)).Replace('-', '')
$evidenceKey = [Convert]::ToBase64String((New-RandomBytes 32))
$content = @"
MSSQL_SA_PASSWORD=$saPassword
DB_PASSWORD=$appPassword
DEMO_PASSWORD=Password123!
WEB_PORT=8080
EVIDENCE_ENCRYPTION_KEY=$evidenceKey
"@
[IO.File]::WriteAllText($envPath, $content + "`n", $utf8)
Write-Host 'Created .env with random database passwords and an evidence encryption key. Do not commit this file.'
