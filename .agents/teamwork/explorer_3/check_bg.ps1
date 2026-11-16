Add-Type -AssemblyName System.Drawing

$imgFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$bmp = [System.Drawing.Bitmap]::FromFile($imgFile)

Write-Host "Pixel at (0, 0): $($bmp.GetPixel(0, 0))"
Write-Host "Pixel at (10, 10): $($bmp.GetPixel(10, 10))"
Write-Host "Pixel at ($($bmp.Width - 1), 0): $($bmp.GetPixel($bmp.Width - 1, 0))"
Write-Host "Pixel at (0, $($bmp.Height - 1)): $($bmp.GetPixel(0, $bmp.Height - 1))"
Write-Host "Pixel at ($($bmp.Width - 1), $($bmp.Height - 1)): $($bmp.GetPixel($bmp.Width - 1, $bmp.Height - 1))"

# Check if background is mostly near-white (R>240, G>240, B>240)
$nearWhiteCount = 0
$totalSample = 0
for ($x = 0; $x -lt $bmp.Width; $x += 10) {
    for ($y = 0; $y -lt $bmp.Height; $y += 10) {
        $totalSample++
        $c = $bmp.GetPixel($x, $y)
        if ($c.R -gt 240 -and $c.G -gt 240 -and $c.B -gt 240) {
            $nearWhiteCount++
        }
    }
}

Write-Host "Near-white pixels: $nearWhiteCount / $totalSample ($([Math]::Round($nearWhiteCount/$totalSample * 100, 1))%)"

$bmp.Dispose()
