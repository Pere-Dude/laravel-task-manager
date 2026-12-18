# TaskFlow
⚠️ **Work in progress** — проект в активной разработке.
Веб-приложение для управления задачами в небольшой команде.

## Стек
Laravel 13 · MySQL 8.4 · Redis 7 · Horizon · Tailwind v3 · Alpine.js · Vite · Docker

## Документация

📘 [RUNBOOK](docs/RUNBOOK.md) — инфраструктура, команды, диагностика 

## Порты

8080 nginx · 8081 adminer · 8025 mailpit · 5173 vite · 33060 mysql · 63790 redis

## Быстрый старт
```bash
git clone https://github.com/Pere-Dude/laravel-task-manager taskflow
cd taskflow
cp .env.example .env            # Windows: copy .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose run --rm node npm install
docker compose run --rm node npm run build
docker compose exec app rm -f public/hot

## После перезагрузки Docker пересобирать не нужно. Достаточно команды
docker compose up -d

