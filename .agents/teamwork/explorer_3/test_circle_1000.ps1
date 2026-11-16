Add-Type -AssemblyName System.Drawing

$srcFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$outDir = 'c:\xampp\htdocs\resulto\.agents\teamwork\explorer_3\test_assets'

$srcBmp = [System.Drawing.Bitmap]::FromFile($srcFile)

# Canvas 1000 x 1000, draw original 844 x 706 centered
$canvSize = 1000
$bmp1000 = New-Object System.Drawing.Bitmap($canvSize, $canvSize, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfx = [System.Drawing.Graphics]::FromImage($bmp1000)
$gfx.Clear([System.Drawing.Color]::White)
$gfx.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gfx.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality

$ox = [int][Math]::Round(($canvSize - $srcBmp.Width) / 2)
$oy = [int][Math]::Round(($canvSize - $srcBmp.Height) / 2)
$gfx.DrawImage($srcBmp, $ox, $oy, $srcBmp.Width, $srcBmp.Height)
$gfx.Dispose()

# Circular clip test on 1000x1000
$circBmp = New-Object System.Drawing.Bitmap($canvSize, $canvSize, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfxCirc = [System.Drawing.Graphics]::FromImage($circBmp)
$gfxCirc.Clear([System.Drawing.Color]::Transparent)

$path = New-Object System.Drawing.Drawing2D.GraphicsPath
$path.AddEllipse(0, 0, $canvSize, $canvSize)
$gfxCirc.SetClip($path)
$gfxCirc.DrawImage($bmp1000, 0, 0)
$gfxCirc.Dispose()

$outFile = Join-Path $outDir 'test_circle_1000.png'
$circBmp.Save($outFile, [System.Drawing.Imaging.ImageFormat]::Png)

$circBmp.Dispose()
$bmp1000.Dispose()
$srcBmp.Dispose()

Write-Host "Saved 1000x1000 circle test image: $outFile"
