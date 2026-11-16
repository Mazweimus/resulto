Add-Type -AssemblyName System.Drawing

$imgFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'

if (-not (Test-Path $imgFile)) {
    Write-Host "File not found: $imgFile"
    exit 1
}

$fileInfo = Get-Item $imgFile
Write-Host "File Name: $($fileInfo.Name)"
Write-Host "File Size: $($fileInfo.Length) bytes ($([Math]::Round($fileInfo.Length / 1KB, 2)) KB)"

$bmp = [System.Drawing.Bitmap]::FromFile($imgFile)
Write-Host "Width: $($bmp.Width)"
Write-Host "Height: $($bmp.Height)"
Write-Host "Aspect Ratio: $([Math]::Round($bmp.Width / $bmp.Height, 4))"
Write-Host "PixelFormat: $($bmp.PixelFormat)"

# Let's sample colors across the image
$step = 4
$colorHistogram = @{}
$redHistogram = @{}

for ($x = 0; $x -lt $bmp.Width; $x += $step) {
    for ($y = 0; $y -lt $bmp.Height; $y += $step) {
        $c = $bmp.GetPixel($x, $y)
        $r = [int]$c.R
        $g = [int]$c.G
        $b = [int]$c.B

        $qr = [int]([Math]::Floor($r / 16) * 16)
        $qg = [int]([Math]::Floor($g / 16) * 16)
        $qb = [int]([Math]::Floor($b / 16) * 16)
        $hex = "#{0:X2}{1:X2}{2:X2}" -f $qr, $qg, $qb

        if (-not $colorHistogram.ContainsKey($hex)) {
            $colorHistogram[$hex] = 0
        }
        $colorHistogram[$hex]++

        # Check if color is distinctly red: R > 120 and R > G + 40 and R > B + 40
        if ($r -gt 100 -and ($r - $g) -gt 35 -and ($r - $b) -gt 35) {
            # Quantize red by 4
            $rr = [int]([Math]::Floor($r / 4) * 4)
            $rg = [int]([Math]::Floor($g / 4) * 4)
            $rb = [int]([Math]::Floor($b / 4) * 4)
            $redHex = "#{0:X2}{1:X2}{2:X2}" -f $rr, $rg, $rb

            if (-not $redHistogram.ContainsKey($redHex)) {
                $redHistogram[$redHex] = 0
            }
            $redHistogram[$redHex]++
        }
    }
}

Write-Host "`n--- TOP 15 OVERALL COLORS (Quantized /16) ---"
$colorHistogram.GetEnumerator() | Sort-Object Value -Descending | Select-Object -First 15 | ForEach-Object {
    Write-Host "$($_.Key): $($_.Value)"
}

Write-Host "`n--- TOP 25 RED SHADES (Quantized /4) ---"
$redHistogram.GetEnumerator() | Sort-Object Value -Descending | Select-Object -First 25 | ForEach-Object {
    Write-Host "$($_.Key): $($_.Value)"
}

$bmp.Dispose()
