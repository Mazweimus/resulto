Add-Type -AssemblyName System.Drawing

$imgFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$bmp = [System.Drawing.Bitmap]::FromFile($imgFile)

$redPixels = [System.Collections.Generic.List[System.Drawing.Color]]::new()

for ($x = 0; $x -lt $bmp.Width; $x++) {
    for ($y = 0; $y -lt $bmp.Height; $y++) {
        $c = $bmp.GetPixel($x, $y)
        # Red condition: R > 120 and R - G > 50 and R - B > 50
        if ($c.R -gt 130 -and ($c.R - $c.G) -gt 60 -and ($c.R - $c.B) -gt 60) {
            $redPixels.Add($c)
        }
    }
}

$bmp.Dispose()

Write-Host "Total pure red pixels sampled: $($redPixels.Count)"

# Average R, G, B
$avgR = ($redPixels | Measure-Object -Property R -Average).Average
$avgG = ($redPixels | Measure-Object -Property G -Average).Average
$avgB = ($redPixels | Measure-Object -Property B -Average).Average

Write-Host ("Average Red RGB: ({0:F1}, {1:F1}, {2:F1})" -f $avgR, $avgG, $avgB)
$avgHex = "#{0:X2}{1:X2}{2:X2}" -f [int][Math]::Round($avgR), [int][Math]::Round($avgG), [int][Math]::Round($avgB)
Write-Host "Average Red Hex: $avgHex"

# Mode / Most Frequent exact RGB
$freq = @{}
foreach ($p in $redPixels) {
    $hex = "#{0:X2}{1:X2}{2:X2}" -f [int]$p.R, [int]$p.G, [int]$p.B
    if (-not $freq.ContainsKey($hex)) { $freq[$hex] = 0 }
    $freq[$hex]++
}

Write-Host "`nTop 10 Most Frequent Exact Red Hex Codes:"
$freq.GetEnumerator() | Sort-Object Value -Descending | Select-Object -First 10 | ForEach-Object {
    Write-Host "  $($_.Key) : $($_.Value) pixels"
}
