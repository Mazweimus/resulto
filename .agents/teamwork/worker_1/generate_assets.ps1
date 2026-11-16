Add-Type -AssemblyName System.Drawing
$src = 'C:\Users\matty\.gemini\antigravity\brain\5c7198fa-4a95-46e3-8c06-710e8d39ecaf\.user_uploaded\media_1794778281276_cbc494bf.jpg'
$targetDir = 'c:\xampp\htdocs\resulto\public\assets\images'

# 1. Copies of Master JPEG
Copy-Item $src "$targetDir\milevska-liga-logo.jpg" -Force
Copy-Item $src "$targetDir\logo-milevska-liga.jpg" -Force

# 2. Master PNG
$srcBmp = [System.Drawing.Bitmap]::FromFile($src)
$srcBmp.Save("$targetDir\logo-milevska-liga.png", [System.Drawing.Imaging.ImageFormat]::Png)

# 3. Square Padded Emblem (1000x1000)
$sq = New-Object System.Drawing.Bitmap(1000, 1000, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$g = [System.Drawing.Graphics]::FromImage($sq)
$g.Clear([System.Drawing.Color]::White)
$g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$g.DrawImage($srcBmp, 78, 147, 844, 706)
$g.Dispose()
$sq.Save("$targetDir\logo-milevska-liga-square.png", [System.Drawing.Imaging.ImageFormat]::Png)

# 4. Favicon 64x64 PNG
$fav = New-Object System.Drawing.Bitmap(64, 64, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gFav = [System.Drawing.Graphics]::FromImage($fav)
$gFav.Clear([System.Drawing.Color]::White)
$gFav.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gFav.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$gFav.DrawImage($sq, 0, 0, 64, 64)
$gFav.Dispose()
$fav.Save("$targetDir\favicon.png", [System.Drawing.Imaging.ImageFormat]::Png)

# 5. Favicon ICO in assets and root
$fav32 = New-Object System.Drawing.Bitmap($fav, 32, 32)
$hIcon = $fav32.GetHicon()
$ico = [System.Drawing.Icon]::FromHandle($hIcon)
$fs = [System.IO.File]::OpenWrite("$targetDir\favicon.ico")
$ico.Save($fs)
$fs.Close()
Copy-Item "$targetDir\favicon.ico" 'c:\xampp\htdocs\resulto\public\favicon.ico' -Force

$fav32.Dispose()
$fav.Dispose()
$sq.Dispose()
$srcBmp.Dispose()
Write-Output "ASSETS_GENERATED_SUCCESSFULLY"
