$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$port = 8000

function Get-MimeType([string]$path) {
    switch ([IO.Path]::GetExtension($path).ToLowerInvariant()) {
        ".html" { "text/html; charset=utf-8" }
        ".css"  { "text/css; charset=utf-8" }
        ".js"   { "application/javascript; charset=utf-8" }
        ".json" { "application/json; charset=utf-8" }
        ".jpg"  { "image/jpeg" }
        ".jpeg" { "image/jpeg" }
        ".png"  { "image/png" }
        ".gif"  { "image/gif" }
        ".webp" { "image/webp" }
        ".svg"  { "image/svg+xml" }
        ".ico"  { "image/x-icon" }
        ".woff" { "font/woff" }
        ".woff2" { "font/woff2" }
        default  { "application/octet-stream" }
    }
}

$listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $port)
try {
    $listener.Start()
} catch {
    Write-Host ""
    Write-Host "Could not start localhost:$port. The port may already be in use." -ForegroundColor Red
    Write-Host "Close the other server/window and double-click run-local.bat again."
    Read-Host "Press Enter to close"
    exit 1
}

Write-Host ""
Write-Host "Virtual Learning College is running." -ForegroundColor Green
Write-Host "Open: http://localhost:$port/"
Write-Host "No PHP, XAMPP, Python or Node.js is required."
Write-Host "Keep this window open while viewing the site. Press Ctrl+C to stop."
Write-Host ""
Start-Process "http://localhost:$port/"

while ($true) {
    $client = $listener.AcceptTcpClient()
    try {
        $stream = $client.GetStream()
        $reader = New-Object System.IO.StreamReader($stream, [Text.Encoding]::ASCII, $false, 1024, $true)
        $requestLine = $reader.ReadLine()
        if ([string]::IsNullOrWhiteSpace($requestLine)) { $client.Close(); continue }
        while (($line = $reader.ReadLine()) -ne $null -and $line -ne "") { }

        $parts = $requestLine.Split(' ')
        if ($parts.Length -lt 2) { $client.Close(); continue }
        $rawPath = [Uri]::UnescapeDataString(($parts[1] -split '\?')[0])
        if ($rawPath -eq "/") { $rawPath = "/index.html" }
        $relative = $rawPath.TrimStart('/').Replace('/', [IO.Path]::DirectorySeparatorChar)
        $candidate = [IO.Path]::GetFullPath((Join-Path $root $relative))
        $rootFull = [IO.Path]::GetFullPath($root + [IO.Path]::DirectorySeparatorChar)

        $status = "200 OK"
        $mime = "text/plain; charset=utf-8"
        [byte[]]$body = @()

        if (-not $candidate.StartsWith($rootFull, [StringComparison]::OrdinalIgnoreCase)) {
            $status = "403 Forbidden"
            $body = [Text.Encoding]::UTF8.GetBytes("403 Forbidden")
        } elseif (Test-Path $candidate -PathType Container) {
            $candidate = Join-Path $candidate "index.html"
            if (Test-Path $candidate -PathType Leaf) {
                $mime = Get-MimeType $candidate
                $body = [IO.File]::ReadAllBytes($candidate)
            } else {
                $status = "404 Not Found"
                $body = [Text.Encoding]::UTF8.GetBytes("404 Not Found")
            }
        } elseif (Test-Path $candidate -PathType Leaf) {
            $mime = Get-MimeType $candidate
            $body = [IO.File]::ReadAllBytes($candidate)
        } else {
            $status = "404 Not Found"
            $body = [Text.Encoding]::UTF8.GetBytes("404 Not Found")
        }

        $header = "HTTP/1.1 $status`r`nContent-Type: $mime`r`nContent-Length: $($body.Length)`r`nCache-Control: no-cache`r`nConnection: close`r`n`r`n"
        $headerBytes = [Text.Encoding]::ASCII.GetBytes($header)
        $stream.Write($headerBytes, 0, $headerBytes.Length)
        if ($body.Length -gt 0) { $stream.Write($body, 0, $body.Length) }
        $stream.Flush()
    } catch {
        # Ignore a single browser request failure and continue serving.
    } finally {
        $client.Close()
    }
}
