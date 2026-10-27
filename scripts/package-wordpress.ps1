param(
    [Parameter(Mandatory = $true)][string]$ThemePath,
    [Parameter(Mandatory = $true)][string]$ArchivePath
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
    foreach ($required in @('style.css', 'index.php', 'functions.php', 'front-page.php', 'landing-title.php', 'landing-description.php', 'inc/request-form.php')) {
        if ($null -eq $zipFile.GetEntry("$themeName/$required")) {
            throw "Missing theme file: $themeName/$required"
        }
    }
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
