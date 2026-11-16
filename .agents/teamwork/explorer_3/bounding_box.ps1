Add-Type -AssemblyName System.Drawing

$imgFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$bmp = [System.Drawing.Bitmap]::FromFile($imgFile)

$minX = $bmp.Width
$maxX = 0
$minY = $bmp.Height
$maxY = 0

for ($x = 0; $x -lt $bmp.Width; $x++) {
    for ($y = 0; $y -lt $bmp.Height; $y++) {
        $c = $bmp.GetPixel($x, $y)
        # Any non-white pixel (R < 250 or G < 250 or B < 250)
        if ($c.R -lt 248 -or $c.G -lt 248 -or $c.B -lt 248) {
            if ($x -lt $minX) { $minX = $x }
            if ($x -gt $maxX) { $maxX = $x }
            if ($y -lt $minY) { $minY = $y }
            if ($y -gt $maxY) { $maxY = $y }
        }
    }
}

$bmp.Dispose()

$w = $maxX - $minX + 1
$h = $maxY - $minY + 1
Write-Host "Non-white bounding box:"
Write-Host "  X: $minX to $maxX (Width: $w px)"
Write-Host "  Y: $minY to $maxY (Height: $h px)"
Write-Host "  Content Aspect Ratio: $([Math]::Round($w / $h, 4))"
Write-Host "  Margins: Left=$minX, Right=$($bmp.Width - 1 - $maxX), Top=$minY, Bottom=$($bmp.Height - 1 - $maxY)"
