param(
    [Parameter(Mandatory = $true)][string]$ThemePath,
    [Parameter(Mandatory = $true)][string]$ArchivePath,
    [switch]$ThemeUpdate
)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$themeDirectory = (Resolve-Path -LiteralPath $ThemePath).Path.TrimEnd([char[]]@('\', '/'))
$themeName = Split-Path -Leaf $themeDirectory

# Windows PowerShell Compress-Archive writes backslashes into entry names.
# Create entries with ZIP-standard forward slashes for Linux hosting.
$archiveStream = [System.IO.File]::Open($ArchivePath, [System.IO.FileMode]::Create)
try {
    $zipFile = [System.IO.Compression.ZipArchive]::new($archiveStream, [System.IO.Compression.ZipArchiveMode]::Create, $true)
    try {
        foreach ($file in Get-ChildItem -LiteralPath $themeDirectory -Recurse -File) {
            $relativePath = $file.FullName.Substring($themeDirectory.Length + 1).Replace('\', '/')
            $entryName = "$themeName/$relativePath"
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $zipFile, $file.FullName, $entryName, [System.IO.Compression.CompressionLevel]::Optimal
            )
        }
    } finally {
        $zipFile.Dispose()
    }
} finally {
    $archiveStream.Dispose()
}

# Validate actual entry names without normalizing separators.
$zipFile = [System.IO.Compression.ZipFile]::OpenRead($ArchivePath)
try {
    foreach ($entry in $zipFile.Entries) {
        if ($entry.FullName.Contains('\') -or -not $entry.FullName.StartsWith("$themeName/")) {
            throw "Invalid ZIP path: $($entry.FullName)"
        }
    }
    $requiredFiles = @('landing.php', 'inc/request-handler.php', 'inc/service-page.php', 'inc/service-seo.php', 'inc/navigation.html')
    if ($ThemeUpdate) {
        $requiredFiles += @('load.php', 'inc/setup.php', 'assets/index.js', 'assets/service.css', 'assets/menu.css', 'assets/hero.webp')
    } else {
        $requiredFiles += @(
            'style.css', 'index.php', 'functions.php', 'front-page.php', 'landing-title.php', 'landing-description.php',
            'inc/request-form.php', 'request.php', 'assets/landing-pod-klyuch/hero.webp'
        )
    }
    foreach ($required in $requiredFiles) {
        if ($null -eq $zipFile.GetEntry("$themeName/$required")) {
            throw "Missing theme file: $themeName/$required"
        }
    }
    if ($ThemeUpdate) { return }
    $reader = [System.IO.StreamReader]::new($zipFile.GetEntry("$themeName/style.css").Open())
    try {
        if ($reader.ReadToEnd() -notmatch '(?m)^Theme Name:\s*\S') {
            throw 'style.css has no Theme Name header.'
        }
    } finally {
        $reader.Dispose()
    }
} finally {
    $zipFile.Dispose()
}
