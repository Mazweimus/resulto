Add-Type -AssemblyName System.Drawing

$favPngPath = 'c:\xampp\htdocs\resulto\public\assets\images\favicon.png'
if (Test-Path $favPngPath) {
    $img = [System.Drawing.Bitmap]::FromFile($favPngPath)
    Write-Host "Favicon PNG: $($img.Width)x$($img.Height), format=$($img.PixelFormat)"
    $img.Dispose()
}

$favIcoPath = 'c:\xampp\htdocs\resulto\public\assets\images\favicon.ico'
if (Test-Path $favIcoPath) {
    $fi = Get-Item $favIcoPath
    Write-Host "Favicon ICO: size=$($fi.Length) bytes"
}

$pubFavIco = 'c:\xampp\htdocs\resulto\public\favicon.ico'
if (Test-Path $pubFavIco) {
    $fi = Get-Item $pubFavIco
    Write-Host "Public root favicon.ico: size=$($fi.Length) bytes"
}

# Check all references to favicon, logo, and faces across the blade files
Write-Host "`n--- REFERENCES IN BLADE TEMPLATES ---"
Get-ChildItem -Path c:\xampp\htdocs\resulto\resources\views -Recurse -Filter *.blade.php | ForEach-Object {
    $file = $_.FullName
    $rel = $file.Replace('c:\xampp\htdocs\resulto\', '')
    $lines = Get-Content $file
    for ($i = 0; $i -lt $lines.Count; $i++) {
        $line = $lines[$i]
        if ($line -match 'logo|favicon|profile_image|face\d+\.jpg|brand-logo') {
            Write-Host "$rel : $($i + 1) : $($line.Trim())"
        }
    }
}
