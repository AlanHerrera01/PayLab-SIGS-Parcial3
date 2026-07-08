param(
    [string]$MysqlDump = "mysqldump",
    [string]$OpenSsl = "openssl",
    [string]$Database = "paylab",
    [string]$User = "root",
    [string]$Password = "",
    [string]$BackupDir = ".\backups",
    [string]$Passphrase = "CambiarEstaFraseAntesDeProduccion"
)

if (!(Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$sqlFile = Join-Path $BackupDir "$Database-$timestamp.sql"
$gzFile = "$sqlFile.gz"
$encFile = "$gzFile.enc"

if ($Password -eq "") {
    & $MysqlDump -u $User $Database | Out-File -Encoding UTF8 $sqlFile
} else {
    & $MysqlDump -u $User "-p$Password" $Database | Out-File -Encoding UTF8 $sqlFile
}

$input = [System.IO.File]::OpenRead($sqlFile)
$output = [System.IO.File]::Create($gzFile)
$gzip = New-Object System.IO.Compression.GZipStream($output, [System.IO.Compression.CompressionMode]::Compress)
$input.CopyTo($gzip)
$gzip.Close()
$output.Close()
$input.Close()

& $OpenSsl enc -aes-256-cbc -salt -pbkdf2 -in $gzFile -out $encFile -pass "pass:$Passphrase"

Remove-Item -LiteralPath $sqlFile
Remove-Item -LiteralPath $gzFile

Write-Host "Backup cifrado creado: $encFile"

