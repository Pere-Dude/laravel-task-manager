# 📘 TaskFlow — Runbook

> Единый справочник по инфраструктуре проекта. Что за что отвечает, как поднимать, что делать если сломалось.

## Содержание

1. [Архитектура проекта](#1-архитектура-проекта)
2. [Структура файлов — что за что отвечает](#2-структура-файлов)
3. [Быстрый старт (клонирование → запуск)](#3-быстрый-старт)
4. [Справочник команд](#4-справочник-команд)
5. [Ежедневный workflow](#5-ежедневный-workflow)
6. [Vite: режимы A и B](#6-vite-режимы-a-и-b)
7. [Диагностика проблем](#7-диагностика-проблем)
8. [Чек-лист «здоровый проект»](#8-чек-лист-здоровый-проект)
9. [Пересборка с нуля](#9-пересборка-с-нуля)
10. [Git-стратегия](#10-git-стратегия)

---

## 1. Архитектура проекта

### Сервисы (9 контейнеров)

| Сервис | Образ | Порт (host → container) | Назначение |
|---|---|---|---|
| `app` | `taskflow-php:latest` (сборка) | — (9000 внутри) | PHP-FPM, исполняет Laravel |
| `nginx` | `nginx:stable-alpine` | `8080 → 80` | Веб-сервер, отдаёт HTTP |
| `db` | `mysql:8.4` | `33060 → 3306` | MySQL, БД проекта |
| `redis` | `redis:7-alpine` | `63790 → 6379` | Redis, очереди + кэш |
| `horizon` | `taskflow-php:latest` | — | Обработчик очередей |
| `scheduler` | `taskflow-php:latest` | — | Cron-задачи Laravel |
| `node` | `node:22-alpine` | `5173 → 5173` | Vite dev-сервер (фронт) |
| `mailpit` | `axllent/mailpit` | `8025 → 8025`, `1025 → 1025` | SMTP + веб-интерфейс для писем |
| `adminer` | `adminer:latest` | `8081 → 8080` | Веб-клиент для БД |

**Смысл портов «нестандартных» (33060, 63790):** чтобы не конфликтовать с локальными MySQL/Redis на хосте. Если их нет — можно маппить `3306:3306` и `6379:6379`.

### Схема взаимодействия

```
[Windows Host]
   │
   ├─ :8080  ──> [nginx] ──fastcgi──> [app (php-fpm)]
   │                 │                      │
   │                 └─ volume ──> ./public  │
   │                                        │
   ├─ :5173  ──> [node (vite)]  ──── HMR ───┤
   │                                        │
   ├─ :8081  ──> [adminer] ──── mysql ──> [db]
   │                                        
   ├─ :8025  ──> [mailpit UI]               
   │                                        │
   └─ :33060 ──> [db] ◄──── pdo_mysql ──────┤
                 [redis] ◄── phpredis ──────┤
                    ▲                       │
                    │                       │
                [horizon] ◄──── queue ──────┘
                [scheduler] ◄── schedule ───┘
```

---

## 2. Структура файлов

### Корень проекта

| Файл | Назначение |
|---|---|
| `Dockerfile` | Сборка PHP-образа. Устанавливает php-расширения, xdebug (через ARG), gosu, composer. |
| `compose.yaml` | Оркестрация 9 контейнеров, сети, volumes, порты. |
| `.env` | Переменные окружения (**не в git**). |
| `.env.example` | Шаблон `.env` (в git) — образец для нового разработчика. |
| `.dockerignore` | Что **не** копировать в образ при сборке. |
| `.gitattributes` | Настройка line endings (`eol=lf` для скриптов — фикс CRLF на Windows). |
| `.gitignore` | Что **не** коммитить в git. |
| `vite.config.js` | Конфиг Vite: HMR, polling, пути для Laravel-плагина. |
| `phpstan.neon` | Конфиг Larastan. |
| `tailwind.config.js`, `postcss.config.js` | Конфиг Tailwind v3 + PostCSS. |
| `package.json`, `package-lock.json` | JS-зависимости (**lock — в git**). |
| `composer.json`, `composer.lock` | PHP-зависимости (**lock — в git**). |

### `docker/`

| Файл | Назначение |
|---|---|
| `docker/php/php.ini` | Настройки PHP (memory_limit, opcache, realpath_cache). |
| `docker/php/www.conf` | Конфиг php-fpm (user=www-data, clear_env, pm, slowlog). |
| `docker/php/entrypoint.sh` | Скрипт старта: mkdir storage, chown, composer install (опц.), gosu drop privileges. |
| `docker/nginx/default.conf` | Виртуальный хост nginx: root, fastcgi, gzip, защита `.env`. |

### `app/` (Laravel-код)

Стандартная структура Laravel. Ключевое:
- `app/Http/Controllers/` — контроллеры
- `app/Models/` — Eloquent-модели
- `app/Policies/` — политики доступа (создадим для TaskFlow)
- `app/Jobs/` — задания очереди
- `app/Notifications/` — уведомления
- `app/Providers/` — сервис-провайдеры (в т.ч. `HorizonServiceProvider`)

### `routes/`

- `routes/web.php` — веб-роуты (Blade + Breeze)
- `routes/api.php` — API (создадим позже, если нужно)

### `resources/`

- `resources/views/` — Blade-шаблоны
- `resources/css/app.css` — входная точка CSS (`@tailwind ...`)
- `resources/js/app.js` — входная точка JS (Alpine.js)

### `database/`

- `database/migrations/` — миграции
- `database/seeders/` — сидеры (демо-данные для showcase)
- `database/factories/` — фабрики (для тестов)

---

## 3. Быстрый старт

### Требования

- **Windows 11 + WSL2** (или macOS/Linux)
- **Docker Desktop** (с WSL2 backend)
- **Git**

### Запуск нового клона

```powershell
# 1. Клонировать
git clone <repo-url> taskflow
cd taskflow

# 2. Создать .env из шаблона
copy .env.example .env

# 3. Поднять всё
docker compose up -d

# 4. Подождать ~10-20 сек пока entrypoint поставит composer-зависимости
docker compose logs -f app
# ищи "vendor not found, installing dependencies..." → затем "php-fpm started"
# Ctrl+C для выхода из логов

# 5. Сгенерировать ключ
docker compose exec app php artisan key:generate

# 6. Выполнить миграции
docker compose exec app php artisan migrate

# 7. (опционально) демо-данные
docker compose exec app php artisan db:seed

# 8. Собрать фронт (Path A, стабильно)
docker compose run --rm node npm install
docker compose run --rm node npm run build
docker compose exec app rm -f public/hot

# 9. Проверка
# - http://localhost:8080      → welcome/login
# - http://localhost:8080/horizon → Horizon dashboard
# - http://localhost:8025      → Mailpit
# - http://localhost:8081      → Adminer (Server: db, User: taskflow, Pass: secret)
```

**Итого: ~9 команд, ~3 минуты.** Это и есть «клон → запуск».

### Если `composer install` в entrypoint не сработал

```powershell
# Вручную
docker compose exec app composer install
```

### Если `npm install` пропущен

```powershell
docker compose run --rm node npm install
```

---

## 4. Справочник команд

### Docker Compose — управление жизненным циклом

| Команда | Что делает |
|---|---|
| `docker compose up -d` | Поднять все сервисы в фоне |
| `docker compose up -d --build` | Пересобрать + поднять |
| `docker compose up -d <service>` | Поднять только один сервис |
| `docker compose down` | Остановить и удалить контейнеры (volumes сохраняются) |
| `docker compose down -v` | **⚠️ Удалить и контейнеры, и volumes (БД тоже!)** |
| `docker compose stop` | Остановить без удаления |
| `docker compose start` | Запустить ранее остановленные |
| `docker compose restart <service>` | Перезапустить конкретный сервис |
| `docker compose rm -f <service>` | Удалить контейнер сервиса (volumes сохранены) |
| `docker compose ps` | Список контейнеров и статусов |
| `docker compose logs -f <service>` | Логи в реальном времени |
| `docker compose logs --tail=50 <service>` | Последние 50 строк логов |

### Docker Compose — выполнение команд

| Команда | Что делает |
|---|---|
| `docker compose exec app <cmd>` | Выполнить в **работающем** контейнере (`app` — сервис) |
| `docker compose exec app bash` | Войти в shell контейнера |
| `docker compose exec app php artisan <cmd>` | Artisan-команда |
| `docker compose run --rm app <cmd>` | Запустить **одноразовый** контейнер, удалить после |
| `docker compose run --rm node npm install` | Установить npm-зависимости |
| `docker compose run --rm node npm run build` | Собрать фронт |

**`exec` vs `run`:** `exec` — в уже работающем контейнере, `run` — новый разовый контейнер. Для `composer`/`npm` в dev лучше `run --rm`, чтобы не засорять рабочий контейнер.

### Laravel / Artisan

| Команда | Что делает |
|---|---|
| `php artisan migrate` | Выполнить новые миграции |
| `php artisan migrate:fresh` | **⚠️ Дропнуть всё и накатить заново** |
| `php artisan migrate:fresh --seed` | То же + сидеры |
| `php artisan db:seed` | Только сидеры |
| `php artisan make:model Task -mfc` | Модель + миграция + фабрика + контроллер |
| `php artisan make:migration create_tasks_table` | Только миграция |
| `php artisan make:controller TaskController --resource` | Resource-контроллер |
| `php artisan make:policy TaskPolicy --model=Task` | Политика |
| `php artisan make:job SendTaskNotification` | Job |
| `php artisan make:notification TaskAssigned` | Notification |
| `php artisan make:request StoreTaskRequest` | Form Request |
| `php artisan route:list` | Список всех роутов |
| `php artisan route:list --path=tasks` | Фильтр роутов |
| `php artisan tinker` | REPL |
| `php artisan tinker --execute="..."` | Одна команда без входа в REPL |
| `php artisan optimize:clear` | **Сбросить все кэши** (config, route, view, cache) |
| `php artisan cache:clear` | Очистить кэш приложения |
| `php artisan config:clear` | Очистить кэш конфигов |
| `php artisan view:clear` | Очистить скомпилированные Blade |
| `php artisan queue:work` | Обработать одну задачу (без Horizon) |
| `php artisan horizon` | Запустить Horizon (в контейнере) |
| `php artisan horizon:terminate` | Graceful shutdown (после деплоя) |
| `php artisan schedule:list` | Список cron-задач |
| `php artisan db:show` | Информация о БД |
| `php artisan about` | Общая сводка окружения |

### Composer

| Команда | Что делает |
|---|---|
| `composer install` | Установить из `composer.lock` |
| `composer install --no-dev` | Без dev-зависимостей (для прода) |
| `composer require <pkg>` | Добавить зависимость |
| `composer require --dev <pkg>` | Добавить dev-зависимость |
| `composer update` | Обновить зависимости (перезаписать lock) |
| `composer dump-autoload` | Пересобрать автозагрузчик |
| `composer require <pkg> -W` | `--with-all-dependencies` — разрешить обновление транзитивных |

**Правило:** в dev — `composer install` (по lock), `composer update` только осознанно.

### Node / NPM

| Команда | Что делает |
|---|---|
| `npm install` | Установить из `package-lock.json` |
| `npm ci` | Установить строго по lock (для CI) |
| `npm run dev` | Vite dev-сервер (Path B) |
| `npm run build` | Собрать для прода (Path A) |
| `npm uninstall <pkg>` | Удалить зависимость |

**Запуск через контейнер:**
```powershell
docker compose run --rm node npm run build
```

### Pest / тесты

| Команда | Что делает |
|---|---|
| `./vendor/bin/pest` | Все тесты |
| `./vendor/bin/pest tests/Feature` | Только Feature |
| `./vendor/bin/pest --filter=TaskTest` | Фильтр по имени |
| `./vendor/bin/pest --parallel` | Параллельно (быстрее) |
| `./vendor/bin/pest --coverage` | С покрытием (нужен xdebug) |

### Larastan / статический анализ

| Команда | Что делает |
|---|---|
| `./vendor/bin/phpstan analyse` | Проверить по `phpstan.neon` |
| `./vendor/bin/phpstan analyse app/Jobs` | Проверить только папку |
| `./vendor/bin/phpstan analyse --level=8` | Другой уровень |

### Pint / форматирование

| Команда | Что делает |
|---|---|
| `./vendor/bin/pint` | Отформатировать весь код |
| `./vendor/bin/pint --test` | Только проверить (для CI) |
| `./vendor/bin/pint app/Models` | Только папку |
| `./vendor/bin/pint --dirty` | Только изменённые файлы (git diff) |

### Redis / БД — проверка из CLI

```powershell
# Redis ping
docker compose exec app php artisan tinker --execute="dump(Illuminate\Support\Facades\Redis::connection()->ping());"
# → true

# MySQL — инфо
docker compose exec app php artisan db:show

# MySQL — напрямую
docker compose exec db mysql -utaskflow -psecret taskflow -e "SHOW TABLES;"

# MySQL — выполнить SQL
docker compose exec db mysql -utaskflow -psecret taskflow -e "SELECT COUNT(*) FROM users;"
```

### Xdebug — проверка

```powershell
docker compose exec app php --ri xdebug
docker compose exec app php -m | Select-String xdebug
```

### Всё вместе — быстрая проверка

```powershell
docker compose ps
docker compose exec app php -m | Select-String -Pattern 'pcntl|redis|pdo_mysql|xdebug'
docker compose exec app php artisan about
docker compose exec app php artisan db:show
docker compose exec app php artisan tinker --execute="dump(Illuminate\Support\Facades\Redis::connection()->ping());"
```

---

## 5. Ежедневный workflow

### Начало дня

```powershell
cd C:\Users\...\laravel-project-configs
docker compose up -d
docker compose ps                    # все 9 Up?
docker compose logs node --tail=5    # vite готов?
```

### Во время разработки

- Правки в `app/`, `routes/`, `resources/views/` — Laravel подхватывает сам (PHP).
- Правки в `resources/css/`, `resources/js/` — HMR через Vite (Path B) **или** ручная сборка (Path A).
- Правки в `.env` — **нужен рестарт**: `docker compose restart app horizon scheduler`.
- Правки в `Dockerfile` — пересборка: `docker compose build app && docker compose up -d`.

### Перед коммитом

```powershell
docker compose exec app ./vendor/bin/pint --dirty
docker compose exec app ./vendor/bin/phpstan analyse
docker compose exec app ./vendor/bin/pest
```

### Конец дня (опционально)

```powershell
docker compose stop
```

Volumes и образы остаются, завтра `docker compose up -d` — всё на месте.

### Полный сброс (если всё сломалось)

```powershell
docker compose down
docker compose up -d --build
```

Если не помогает — **см. раздел «Пересборка с нуля»**.

---

## 6. Vite: режимы A и B

### Как работает `@vite()` в Blade

Хелпер `@vite('resources/css/app.css')` смотрит на наличие файла `public/hot`:

- **Есть `public/hot`** → dev-режим → ссылается на `http://localhost:5173/...` → ассеты отдаёт Vite.
- **Нет `public/hot`** → build-режим → читает `public/build/manifest.json` → ассеты отдаёт nginx.

`public/hot` создаётся при старте Vite и удаляется при остановке.

### Path A — Build (стабильность, демо, CI)

**Включить:**
```powershell
docker compose stop node
docker compose exec app rm -f public/hot
docker compose run --rm node npm run build
```

**Изменения → пересборка:**
```powershell
docker compose run --rm node npm run build
```
+ **F5** в браузере.

**Когда:** демо, скриншоты, CI, деплой, «нужно чтобы работало предсказуемо».

### Path B — Dev/HMR (разработка)

**Включить:**
```powershell
docker compose up -d node
docker compose logs node --tail=5
# ждёшь "Local: http://localhost:5173"
docker compose exec app cat public/hot
# → http://localhost:5173
```

**Изменения → мгновенно.** Сохранил файл → браузер сам обновился.

**Когда:** активная разработка фронта, дизайн, вёрстка.

### Переключение

**A → B:**
```powershell
docker compose up -d node
```

**B → A:**
```powershell
docker compose stop node
docker compose exec app rm -f public/hot
docker compose run --rm node npm run build
```

### Настройки HMR для Docker на Windows

В `vite.config.js`:

```js
server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    hmr: { host: 'localhost' },       // ← браузер идёт на localhost, не на 172.18.x.x
    watch: {
        usePolling: true,              // ← Windows bind-mount не даёт inotify
        interval: 150,                 // ← 100-300 мс — sweet spot
    },
},
```

### Что коммитить

- ✅ `vite.config.js`, `package.json`, `package-lock.json`, `resources/`
- ❌ `public/build/`, `public/hot`, `node_modules/`

---

## 7. Диагностика проблем

### Контейнеры

| Симптом | Причина | Фикс |
|---|---|---|
| `docker compose ps` показывает `Exited` | Упал при старте | `docker compose logs <service>` — смотреть ошибку |
| Порт занят | Другой процесс на хосте | Сменить host-порт в `compose.yaml` |
| `service "X" is not running` при `exec` | Контейнер упал | `docker compose up -d X` + логи |
| `permission denied` на `storage/` | Bind-mount UID mismatch | `docker compose exec app chown -R www-data:www-data storage bootstrap/cache` |

### PHP / Laravel

| Симптом | Причина | Фикс |
|---|---|---|
| `Class not found` | Autoloader устарел | `composer dump-autoload` |
| `Target class does not exist` | Кэш роутов | `php artisan optimize:clear` |
| Белый экран | Ошибка PHP, но `display_errors = Off` | `docker compose exec app tail -f storage/logs/laravel.log` |
| `502 Bad Gateway` от nginx | app-контейнер не отвечает | `docker compose logs app` — там ошибка |
| `.env` не применился | Laravel кэшировал конфиг | `php artisan config:clear` + `docker compose restart app` |
| Медленно работает на Windows | realpath_cache мал | Проверить `php.ini` (`realpath_cache_size = 4096K`) |

### Vite / Tailwind

| Симптом | Причина | Фикс |
|---|---|---|
| Страница без стилей | `public/hot` «залип» | `rm public/hot` + `npm run build` |
| HMR не работает | `usePolling` выключен | `watch.usePolling: true` в `vite.config.js` |
| HMR медленный | `interval: 300` | `interval: 150` |
| `@vite` ссылается на `172.18.x.x` | `hmr.host` не задан | `hmr.host: 'localhost'` |
| `Vite manifest not found` | Нет `public/build/manifest.json` | `npm run build` |
| `Cannot use @tailwindcss/vite with tailwindcss@3` | Смесь версий | Удалить `@tailwindcss/vite` (v4) — он не нужен для v3 |

### Очереди / Horizon

| Симптом | Причина | Фикс |
|---|---|---|
| `pcntl_async_signals undefined` | Нет расширения `pcntl` | Собрать с `pcntl` в `Dockerfile` |
| `Connection refused` на Redis | `REDIS_HOST=127.0.0.1` | `REDIS_HOST=redis` |
| Задачи не обрабатываются | Horizon не запущен | `docker compose ps horizon` → `up -d` |
| `Command "horizon" is not defined` | `HorizonServiceProvider` не зарегистрирован | Проверить `bootstrap/providers.php` |
| Задача навсегда в `Pending` | Воркер упал | `docker compose logs horizon` |
| `Horizon is down` после правок | Нужен restart | `docker compose restart horizon` |

### Почта

| Симптом | Причина | Фикс |
|---|---|---|
| Письма не приходят в Mailpit | `MAIL_MAILER=log` | `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit` |
| `Connection refused` на mailpit:1025 | Mailpit не запущен | `docker compose up -d mailpit` |
| Письма в `laravel.log`, а не Mailpit | Кэш конфига | `config:clear` + restart |

### Xdebug

| Симптом | Причина | Фикс |
|---|---|---|
| Не останавливается на брейкпоинте | Порт 9003 не проброшен в IDE | В VS Code: `"port": 9003` в `launch.json` |
| Не останавливается | `xdebug.start_with_request = no` | Поставить `yes` в `php.ini` |
| `502` при долгой отладке | Таймаут nginx | `fastcgi_read_timeout 300` в `default.conf` |
| Не видит файлы | `pathMappings` не настроен | `"/var/www/html": "${workspaceFolder}"` |

### Docker / Windows

| Симптом | Причина | Фикс |
|---|---|---|
| `bad interpreter: /bin/sh^M` | CRLF в `.sh` | Пересохранить в LF; `.gitattributes` с `eol=lf` |
| `dubious ownership` от git | Bind-mount UID | `git config --system --add safe.directory /var/www/html` в Dockerfile |
| `composer cache not writable` | Нет `$HOME` для www-data | `mkdir /var/www/.composer && chown www-data` в Dockerfile |
| `vendor does not exist` | Named volume от root | `chown vendor` в entrypoint |
| Медленная работа файловой системы | Проект на `C:\` | В WSL2 backend; опционально переносить в `\\wsl$` |
| docker compose ps показывает не все 9 сервисов Up | у части сервисов в compose.yaml нет restart: unless-stopped | Быстрый: docker compose up -d; Долгосрочный: restart: unless-stopped всем сервисам в compose.yaml, затем docker compose up -d --force-recreate. |
---

## 8. Чек-лист «здоровый проект»

Прогоняй после серьёзных правок или раз в неделю.

```powershell
# 1. Все контейнеры
docker compose ps
# Ожидание: 9 сервисов Up (или Up healthy)

# 2. PHP-расширения
docker compose exec app php -m | Select-String -Pattern 'pcntl|posix|redis|pdo_mysql|intl|zip|bcmath|gd|opcache|xdebug'
# Ожидание: все строки

# 3. БД
docker compose exec app php artisan db:show
# Ожидание: MySQL 8.4, список таблиц

# 4. Redis
docker compose exec app php artisan tinker --execute="dump(Illuminate\Support\Facades\Redis::connection()->ping());"
# Ожидание: true

# 5. HTTP
curl.exe -s -o NUL -w "%{http_code}" http://localhost:8080/up
# Ожидание: 200

# 6. Horizon жив
docker compose logs horizon --tail=3
# Ожидание: "Horizon started successfully"

# 7. Scheduler жив
docker compose exec scheduler php artisan schedule:list
# Ожидание: список (может быть пуст)

# 8. Тестовая задача проходит
docker compose exec app php artisan tinker --execute="dispatch(new App\Jobs\SmokeTestJob);"
Start-Sleep -Seconds 3
docker compose logs horizon --tail=3
# Ожидание: "SmokeTestJob ... DONE"
```

Если всё ✅ — проект здоров.

---

## 9. Пересборка с нуля

Когда: после глобальных правок, или чтобы проверить, что проект воспроизводится.

### Вариант A — мягкий сброс (volumes сохраняются)

```powershell
docker compose down
docker compose up -d --build
```

### Вариант B — жёсткий сброс (⚠️ **удалит БД**)

```powershell
docker compose down -v              # -v удаляет named volumes, включая db-data
docker compose build --no-cache app
docker compose up -d
docker compose exec app php artisan migrate
```

### Вариант C — полностью в чистую папку (проверка воспроизводимости)

```powershell
# 1. Закоммить всё нужное
git add . && git commit -m "wip"

# 2. Клонировать в чистую папку
cd ..
git clone <repo-url> taskflow-test
cd taskflow-test
copy .env.example .env

# 3. Запустить
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose run --rm node npm install
docker compose run --rm node npm run build
docker compose exec app rm -f public/hot

# 4. Если всё работает — репозиторий воспроизводим ✅
```

---

## 10. Git-стратегия

### Что НЕ коммитим (уже в `.gitignore`)

- `vendor/`, `node_modules/`
- `.env`, `.env.backup`
- `public/build/`, `public/hot`
- `storage/logs/*`, `storage/framework/*`
- `.phpunit.result.cache`, `.phpunit.cache`
- `.idea/`, `.vscode/` (кроме `.vscode/launch.json`, если хочешь)
- `_ide_helper.php`

### Что ОБЯЗАТЕЛЬНО коммитим

- **`composer.lock`, `package-lock.json`** — фиксация версий
- `Dockerfile`, `compose.yaml`, `docker/`, `.dockerignore`, `.gitattributes`
- `.env.example`
- `phpstan.neon`, `pint.json`, `vite.config.js`, `tailwind.config.js`, `postcss.config.js`
- **`README.md`, `docs/`**
- Всё в `app/`, `routes/`, `resources/`, `database/`, `config/`, `tests/`

### Рекомендуемая история коммитов (пошагово)

```
1. chore: initial docker infrastructure
   Dockerfile, compose.yaml, docker/, .dockerignore, .gitattributes, .env.example

2. chore: bootstrap Laravel 13
   Artisan-файлы, app/, bootstrap/, config/, database/, public/, resources/, routes/, tests/

3. feat: install Breeze (blade stack)
   Изменения после breeze:install blade

4. chore: install dev tooling
   Pest, Larastan, Pint, Horizon, phpstan.neon, config/horizon.php

5. fix: Vite HMR for Docker on Windows
   vite.config.js с hmr.host и usePolling

6. docs: add project runbook
   docs/RUNBOOK.md, README.md

7+. feat: <фича> для TaskFlow (модели, контроллеры, views)
   ...по модулям
```

Каждый коммит — **рабочая точка**. Если что-то сломалось — можно вернуться.

### Правила

- **Один коммит = одна логическая единица.** Не мешай «фикс Vite» и «новая модель».
- **Сообщение в императиве, на английском:** `feat: add task creation form` (не «добавил форму»).
- **Префиксы Conventional Commits:** `feat:`, `fix:`, `chore:`, `docs:`, `refactor:`, `test:`, `style:`.
- **`.env` — НИКОГДА.** Если закоммитил — считай, ключи утекли.

---

## 📎 Приложение: полезные ссылки

- Laravel 13 docs: https://laravel.com/docs/12.x
- Laravel Breeze: https://laravel.com/docs/12.x/starter-kits#breeze
- Horizon: https://laravel.com/docs/12.x/horizon
- Pest: https://pestphp.com/docs/
- Larastan: https://github.com/larastan/larastan
- Vite + Laravel: https://laravel.com/docs/12.x/vite
- Tailwind v3: https://v3.tailwindcss.com/
