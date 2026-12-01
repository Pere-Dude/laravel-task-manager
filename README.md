# TaskFlow

Веб-приложение для управления задачами в небольшой команде.

## Стек
Laravel 13 · MySQL 8.4 · Redis 7 · Horizon · Tailwind v3 · Alpine.js · Vite · Docker

## Порты

8080 nginx · 8081 adminer · 8025 mailpit · 5173 vite · 33060 mysql · 63790 redis

## Быстрый старт
```bash
git clone <repo-url> taskflow
cd taskflow
cp .env.example .env            # Windows: copy .env.example .env
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose run --rm node npm install
docker compose run --rm node npm run build
docker compose exec app rm -f public/hot

