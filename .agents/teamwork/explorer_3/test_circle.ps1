Add-Type -AssemblyName System.Drawing

$sqFile = 'c:\xampp\htdocs\resulto\.agents\teamwork\explorer_3\test_assets\test_logo_square.png'
$sqBmp = [System.Drawing.Bitmap]::FromFile($sqFile)

# Create a circular clipped version to inspect
$circBmp = New-Object System.Drawing.Bitmap($sqBmp.Width, $sqBmp.Height, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfx = [System.Drawing.Graphics]::FromImage($circBmp)
$gfx.Clear([System.Drawing.Color]::Transparent)

$path = New-Object System.Drawing.Drawing2D.GraphicsPath
$path.AddEllipse(0, 0, $sqBmp.Width, $sqBmp.Height)
$gfx.SetClip($path)
$gfx.DrawImage($sqBmp, 0, 0)
$gfx.Dispose()

$outFile = 'c:\xampp\htdocs\resulto\.agents\teamwork\explorer_3\test_assets\test_circle_clipped.png'
$circBmp.Save($outFile, [System.Drawing.Imaging.ImageFormat]::Png)

$circBmp.Dispose()
$sqBmp.Dispose()
Write-Host "Saved circular test image: $outFile"
