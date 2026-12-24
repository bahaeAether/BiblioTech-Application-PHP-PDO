#!/usr/bin/env bash

set -Eeuo pipefail

echo "=================================="
echo "  Mediatheque - Project Setup"
echo "=================================="
echo

# 1. Check Docker
if ! command -v docker >/dev/null 2>&1; then
    echo "Error: Docker is not installed."
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "Error: Docker is not running."
    echo "Please start Docker Desktop and try again."
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    echo "Error: Docker Compose is not available."
    exit 1
fi

echo "Docker is ready."
echo

# 2. Create or reuse .env
reuse="no"

if [[ -f .env ]]; then
    read -r -p "Existing .env found. Reuse it? [Y/n]: " answer

    if [[ ! "$answer" =~ ^[Nn]$ ]]; then
        reuse="yes"
    fi
fi

if [[ "$reuse" != "yes" ]]; then

    echo
    echo "Database configuration"
    echo "Allowed characters: letters, numbers, _ @ % + = : , . ! -"
    echo

    read -r -p "Database name [mediatheque]: " DB_NAME
    DB_NAME=${DB_NAME:-mediatheque}

    read -r -p "Database username: " DB_USER

    if [[ ! "$DB_NAME" =~ ^[-A-Za-z0-9_@%+=:,.!]+$ ]] ||
       [[ ! "$DB_USER" =~ ^[-A-Za-z0-9_@%+=:,.!]+$ ]]; then
        echo "Error: Invalid database name or username."
        exit 1
    fi

    while true; do
        read -r -s -p "Database password: " DB_PASSWORD
        echo

        if [[ -z "$DB_PASSWORD" ]]; then
            echo "Password cannot be empty."
            continue
        fi

        if [[ ! "$DB_PASSWORD" =~ ^[-A-Za-z0-9_@%+=:,.!]+$ ]]; then
            echo "Password contains unsupported characters."
            continue
        fi

        read -r -s -p "Confirm password: " PASSWORD_CONFIRM
        echo

        if [[ "$DB_PASSWORD" == "$PASSWORD_CONFIRM" ]]; then
            break
        fi

        echo "Passwords do not match. Try again."
    done

    # Protect the generated credentials
    umask 077

    cat > .env <<EOF
DB_HOST=db
DB_PORT=5432
DB_NAME=$DB_NAME
DB_USER=$DB_USER
DB_PASSWORD=$DB_PASSWORD
EOF

    echo
    echo ".env created successfully."
fi

# 3. Start the application
echo
echo "Building and starting the application..."

docker compose up --build -d

# 4. Wait for PostgreSQL
echo
echo "Waiting for PostgreSQL..."

for attempt in {1..30}; do
    if docker compose exec -T db pg_isready >/dev/null 2>&1; then
        echo "PostgreSQL is ready!"
        break
    fi

    if [[ "$attempt" -eq 30 ]]; then
        echo "Error: PostgreSQL did not become ready."
        echo "Check the logs with: docker compose logs db"
        exit 1
    fi

    sleep 2
done

# 5. Show container status
echo

# Read DB_NAME from .env (handles both newly created and reused .env files)
DB_NAME=$(grep -E '^DB_NAME=' .env | cut -d '=' -f2- | tr -d '\r')

docker compose ps | grep -F -- "$DB_NAME" || true


echo
echo "=================================="
echo "  Setup completed successfully!"
echo "  Open: http://localhost:8080"
echo "=================================="
