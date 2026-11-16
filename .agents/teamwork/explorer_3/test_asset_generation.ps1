Add-Type -AssemblyName System.Drawing

$srcFile = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$outDir = 'c:\xampp\htdocs\resulto\.agents\teamwork\explorer_3\test_assets'

if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir -Force | Out-Null
}

$srcBmp = [System.Drawing.Bitmap]::FromFile($srcFile)

# 1. Create a Square Canvas version (e.g. 880 x 880) with white background
$sqSize = 880
$sqBmp = New-Object System.Drawing.Bitmap($sqSize, $sqSize, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfx = [System.Drawing.Graphics]::FromImage($sqBmp)
$gfx.Clear([System.Drawing.Color]::White)
$gfx.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gfx.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$gfx.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

$offsetX = [int][Math]::Round(($sqSize - $srcBmp.Width) / 2)
$offsetY = [int][Math]::Round(($sqSize - $srcBmp.Height) / 2)

$gfx.DrawImage($srcBmp, $offsetX, $offsetY, $srcBmp.Width, $srcBmp.Height)
$gfx.Dispose()

$sqFile = Join-Path $outDir 'test_logo_square.png'
$sqBmp.Save($sqFile, [System.Drawing.Imaging.ImageFormat]::Png)
Write-Host "Created test square image: $sqFile"

# 2. Test Favicon (32x32)
$favBmp = New-Object System.Drawing.Bitmap(32, 32, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfxFav = [System.Drawing.Graphics]::FromImage($favBmp)
$gfxFav.Clear([System.Drawing.Color]::White)
$gfxFav.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gfxFav.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$gfxFav.DrawImage($sqBmp, 0, 0, 32, 32)
$gfxFav.Dispose()

$favFile = Join-Path $outDir 'test_favicon_32.png'
$favBmp.Save($favFile, [System.Drawing.Imaging.ImageFormat]::Png)
Write-Host "Created test favicon 32x32: $favFile"

# 3. Test Avatar / Profile 64x64
$avBmp = New-Object System.Drawing.Bitmap(64, 64, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfxAv = [System.Drawing.Graphics]::FromImage($avBmp)
$gfxAv.Clear([System.Drawing.Color]::White)
$gfxAv.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gfxAv.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$gfxAv.DrawImage($sqBmp, 0, 0, 64, 64)
$gfxAv.Dispose()

$avFile = Join-Path $outDir 'test_avatar_64.png'
$avBmp.Save($avFile, [System.Drawing.Imaging.ImageFormat]::Png)
Write-Host "Created test avatar 64x64: $avFile"

$sqBmp.Dispose()
$favBmp.Dispose()
$avBmp.Dispose()
$srcBmp.Dispose()

Write-Host "Asset generation test completed successfully!"
