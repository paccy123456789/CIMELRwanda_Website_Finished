$files = @(
    "about.php",
    "service.php",
    "feature.php",
    "team.php",
    "testimonial.php",
    "blog.php",
    "quote.php",
    "faqs.php",
    "contact.php"
)

foreach ($file in $files) {
    if (Test-Path $file) {
        $content = Get-Content $file -Raw
        
        # Check if Login link already exists
        if ($content -notmatch 'href="login.php"') {
            # Regex to find the Contact link
            $pattern = '<a href="contact.php" class="nav-item nav-link">Contact</a>'
            $replacement = '<a href="contact.php" class="nav-item nav-link">Contact</a>
                <a href="login.php" class="nav-item nav-link text-primary fw-bold">Login</a>'
            
            $newContent = $content -replace [regex]::Escape($pattern), $replacement
            
            if ($content -ne $newContent) {
                $newContent | Set-Content $file -Encoding UTF8
                Write-Host "Updated $file"
            } else {
                Write-Host "Pattern not found in $file"
            }
        } else {
            Write-Host "Login link already exists in $file"
        }
    } else {
        Write-Host "File not found: $file"
    }
}
