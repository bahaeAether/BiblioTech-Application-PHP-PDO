# setup.ps1
$ErrorActionPreference = "Stop"

Write-Host "=================================="
Write-Host "  Mediatheque - Project Setup"
Write-Host "=================================="
Write-Host ""

# 1. Check Docker
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Host "Error: Docker is not installed." -ForegroundColor Red
    exit 1
}

docker info *> $null
if ($LASTEXITCODE -ne 0) {
    Write-Host "Error: Docker is not running." -ForegroundColor Red
    Write-Host "Please start Docker Desktop and try again."
    exit 1
}

docker compose version *> $null
if ($LASTEXITCODE -ne 0) {
    Write-Host "Error: Docker Compose is not available." -ForegroundColor Red
    exit 1
}

Write-Host "Docker is ready." -ForegroundColor Green
Write-Host ""

# 2. Create or reuse .env
$reuse = "no"

if (Test-Path ".env") {
    $answer = Read-Host "Existing .env found. Reuse it? [Y/n]"
    if ($answer -notmatch "^[Nn]$") {
        $reuse = "yes"
    }
}

if ($reuse -ne "yes") {
    Write-Host ""
    Write-Host "Database configuration"
    Write-Host "Allowed characters: letters, numbers, _ @ % + = : , . ! -"
    Write-Host ""

    $DB_NAME = Read-Host "Database name [mediatheque]"
    if ([string]::IsNullOrWhiteSpace($DB_NAME)) {
        $DB_NAME = "mediatheque"
    }

    $DB_USER = Read-Host "Database username"

    $validPattern = "^[-A-Za-z0-9_@%+=:,.!]+$"
    if (($DB_NAME -notmatch $validPattern) -or ($DB_USER -notmatch $validPattern)) {
        Write-Host "Error: Invalid database name or username." -ForegroundColor Red
        exit 1
    }

    while ($true) {
        $securePass = Read-Host "Database password" -AsSecureString
        $DB_PASSWORD = [System.Net.NetworkCredential]::new("", $securePass).Password

        if ([string]::IsNullOrEmpty($DB_PASSWORD)) {
            Write-Host "Password cannot be empty." -ForegroundColor Yellow
            continue
        }

        if ($DB_PASSWORD -notmatch $validPattern) {
            Write-Host "Password contains unsupported characters." -ForegroundColor Yellow
            continue
        }

        $secureConfirm = Read-Host "Confirm password" -AsSecureString
        $PASSWORD_CONFIRM = [System.Net.NetworkCredential]::new("", $secureConfirm).Password

        if ($DB_PASSWORD -ceq $PASSWORD_CONFIRM) {
            break
        }

        Write-Host "Passwords do not match. Try again." -ForegroundColor Yellow
    }

    $envContent = @"
DB_HOST=db
DB_PORT=5432
DB_NAME=$DB_NAME
DB_USER=$DB_USER
DB_PASSWORD=$DB_PASSWORD
"@

    # Write .env with UTF-8 encoding without BOM (prevents Docker Compose parsing issues)
    $utf8NoBom = [System.Text.UTF8Encoding]::new($false)
    [System.IO.File]::WriteAllText("$PWD\.env", $envContent, $utf8NoBom)

    Write-Host ""
    Write-Host ".env created successfully." -ForegroundColor Green
}

# 3. Start the application
Write-Host ""
Write-Host "Building and starting the application..."

docker compose up --build -d
if ($LASTEXITCODE -ne 0) {
    Write-Host "Error: Failed to start Docker Compose services." -ForegroundColor Red
    exit 1
}

# 4. Wait for PostgreSQL
Write-Host ""
Write-Host "Waiting for PostgreSQL..."

$ready = $false
for ($attempt = 1; $attempt -le 30; $attempt++) {
    docker compose exec -T db pg_isready *> $null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "PostgreSQL is ready!" -ForegroundColor Green
        $ready = $true
        break
    }

    Start-Sleep -Seconds 2
}

if (-not $ready) {
    Write-Host "Error: PostgreSQL did not become ready." -ForegroundColor Red
    Write-Host "Check the logs with: docker compose logs db"
    exit 1
}

# 5. Show container status
Write-Host ""

# Read DB_NAME from .env (handles both newly created and reused .env files)
$dbNameLine = Get-Content ".env" | Where-Object { $_ -match "^DB_NAME=" }
$DB_NAME = ($dbNameLine -split "=", 2)[1].Trim()

docker compose ps | Select-String -Pattern ([regex]::Escape($DB_NAME))


Write-Host ""
Write-Host "=================================="
Write-Host "  Setup completed successfully!"
Write-Host "  Open: http://localhost:8080"
Write-Host "=================================="
