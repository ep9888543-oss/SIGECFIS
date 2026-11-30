#!/usr/bin/env bash
# Ejecutar UNA sola vez, desde la raíz del repo: bash scripts/init.sh
set -e
[ -f .env ] || cp .env.example .env

echo ">> Creando proyecto Laravel en ./backend ..."
docker run --rm -v "$PWD/backend":/app -w /app composer:2 \
  sh -c "composer create-project laravel/laravel /tmp/l --no-interaction && cp -r /tmp/l/. /app/ \
         && composer require laravel/sanctum"

echo ">> Creando frontend React (Vite) en ./frontend ..."
docker run --rm -v "$PWD/frontend":/app -w /app node:20-alpine \
  sh -c "npm create vite@latest . -- --template react && npm install axios react-router-dom"

echo ">> Listo. Ahora: docker compose up --build"
