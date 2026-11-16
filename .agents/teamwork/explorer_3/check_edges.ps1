Add-Type -AssemblyName System.Drawing

$imgFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$bmp = [System.Drawing.Bitmap]::FromFile($imgFile)

Write-Host "Top edge non-white pixels:"
for ($x = 0; $x -lt $bmp.Width; $x++) {
    $c = $bmp.GetPixel($x, 0)
    if ($c.R -lt 240 -or $c.G -lt 240 -or $c.B -lt 240) {
        Write-Host "  ($x, 0): $c"
    }
}

Write-Host "Bottom edge non-white pixels:"
for ($x = 0; $x -lt $bmp.Width; $x++) {
    $c = $bmp.GetPixel($x, $bmp.Height - 1)
    if ($c.R -lt 240 -or $c.G -lt 240 -or $c.B -lt 240) {
        Write-Host "  ($x, $($bmp.Height - 1)): $c"
    }
}

Write-Host "Left edge non-white pixels:"
for ($y = 0; $y -lt $bmp.Height; $y++) {
    $c = $bmp.GetPixel(0, $y)
    if ($c.R -lt 240 -or $c.G -lt 240 -or $c.B -lt 240) {
        Write-Host "  (0, $y): $c"
    }
}

Write-Host "Right edge non-white pixels:"
for ($y = 0; $y -lt $bmp.Height; $y++) {
    $c = $bmp.GetPixel($bmp.Width - 1, $y)
    if ($c.R -lt 240 -or $c.G -lt 240 -or $c.B -lt 240) {
        Write-Host "  ($($bmp.Width - 1), $y): $c"
    }
}

$bmp.Dispose()
