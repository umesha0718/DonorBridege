$ErrorActionPreference = 'Stop'
Write-Host 'DonorBridge - initial administrator setup'
Write-Host 'Name: Admin'
Write-Host 'Email: admin@example.com'
Write-Host 'Use at least 12 characters. Your password will not be displayed.'
$adminSecret = Read-Host 'Enter new admin password' -AsSecureString
$adminConfirm = Read-Host 'Confirm password' -AsSecureString
$adminPointer = [IntPtr]::Zero
$confirmPointer = [IntPtr]::Zero
try {
    $adminPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminSecret)
    $confirmPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminConfirm)
    $adminPlain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($adminPointer)
    $confirmPlain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmPointer)
    if ($adminPlain -cne $confirmPlain) { throw 'Passwords do not match. Run setup again.' }
    $OutputEncoding = New-Object Text.UTF8Encoding($false)
    @{password=$adminPlain} | ConvertTo-Json -Compress | & 'C:\xampp\php\php.exe' (Join-Path $PSScriptRoot 'setup-admin.php')
    if ($LASTEXITCODE -ne 0) { throw 'Setup did not complete. See the message above.' }
} finally {
    if ($adminPointer -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($adminPointer) }
    if ($confirmPointer -ne [IntPtr]::Zero) { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmPointer) }
    $adminPlain = $null
    $confirmPlain = $null
    $adminSecret.Dispose()
    $adminConfirm.Dispose()
}
