Get-ChildItem *.php | ForEach-Object {
    $content = Get-Content $_.FullName -Raw
    $newContent = $content -replace 'href="([^"]+)\.html"', 'href="$1.php"'
    $newContent = $newContent -replace "href='([^']+)\.html'", "href='$1.php'"
    if ($content -ne $newContent) {
        $newContent | Set-Content $_.FullName -Encoding UTF8
        Write-Host "Updated $($_.Name)"
    }
}
