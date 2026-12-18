# ТЗ v1.1 — TaskFlow

## 1. Общее описание

**TaskFlow** — веб-приложение для управления задачами в небольшой команде. Пользователи с разными ролями создают задачи, назначают исполнителей, комментируют (с ветвлением до 3 уровней), получают in-app уведомления. Задачи не удаляются физически, а мягко удаляются (Admin может восстановить). Интерфейс двуязычный (RU/EN), десктоп-фокус с минимальной адаптацией под мобильные.

**Цель проекта:** showcase-портфолио для демонстрации навыков Laravel, Docker, архитектурного мышления.

## 2. Технический стек

| **Слой** | **Технология** |
| :-: | :-: |
| Backend | Laravel 13, PHP 8.4 |
| БД | MySQL 8.4 |
| Кэш / Очереди | Redis 7 (только очереди + Horizon) |
| Фронтенд | Blade + Tailwind CSS v3 + Alpine.js |
| Аутентификация | Laravel Breeze (Blade) |
| Роли | `spatie/laravel-permission` (одна роль на пользователя) |
| Activity log | `spatie/laravel-activitylog` |
| Тесты | Pest |
| Статический анализ | Larastan (level 6) |
| Форматирование | Laravel Pint |
| CI | GitHub Actions |
| Контейнеризация | Docker Compose (9 сервисов) |
| Phase 2 | `spatie/laravel-medialibrary` |

## 3. Роли и матрица прав

**4 роли:** `admin`, `manager`, `executor`, `observer`. **Строго одна роль на пользователя.**

### 3.1 Жизненный цикл роли

**Ключевой инвариант:**

**Observer ⇔ 0 задач.** Пользователь может быть Observer'ом только если у него **никогда** не было задач (ни как author, ни как assignee, включая soft-deleted).

Из инварианта следуют правила:

- **Понижение в Observer** — блокируется, если у пользователя есть **любые** задачи (даже `done`, даже `cancelled`, даже soft-deleted).

- **Повышение из Observer** — **всегда разрешено** (у Observer'а задач нет по определению).

- **Observer больше НЕ terminal role** — можно повысить до admin/manager/executor.

- **«Уволенный сотрудник»** = `is_active = false` (деактивация). **НЕ понижается до Observer'а** — у него есть исторические задачи.

### 3.2 Таблица переходов ролей

| **От → К** | **Условие** |
| :-: | :-: |
| admin → manager/executor | ✅ всегда (если не последний Admin) |
| admin → observer | ⚠️ только если **0 задач** + не последний Admin |
| manager → admin/executor | ✅ всегда |
| manager → observer | ⚠️ только если **0 задач** |
| executor → admin/manager | ✅ всегда |
| executor → observer | ⚠️ только если **0 задач** |
| observer → admin/manager/executor | ✅ **всегда** |
| observer → observer | ✅ no-op |
| себя-понизить (любой) | ⚠️ не последний Admin |

### 3.3 Регистрация и приглашения

- **Регистрация через **`/register` → **всегда **`observer`

- **Invite-flow** → роль выбирает Admin (любая из 4)

- **Первый Admin** создаётся через `AdminSeeder` (env-переменные)

### 3.4 Матрица прав

| **Действие** | **Admin** | **Manager** | **Executor** | **Observer** |
| :-: | :-: | :-: | :-: | :-: |
| Регистрация / вход | ✓ | ✓ | ✓ | ✓ |
| Редактировать свой профиль | ✓ | ✓ | ✓ | ✓ |
| Менять язык интерфейса | ✓ | ✓ | ✓ | ✓ |
| Создать задачу | ✓ | ✓ | ✓ | ✗ |
| Назначить исполнителя(assign) | ✓ | ✓ | ✓ | ✗ |
| Назначить **себя** исполнителем | ✓ | ✓ | ✓ | ✗ |
| Видеть все задачи | ✓ | ✓ (кроме чужих draft) | ✗ | ✗ |
| Видеть свои draft'ы | ✓ | ✓ | ✓ | ✗ |
| Видеть задачи, где автор/исполнитель | ✓ | ✓ | ✓ | ✗ (у Observer'а нет задач) |
| Видеть задачи, где наблюдатель | ✓ | ✓ | ✓ | ✓ |
| Редактировать задачу (title, desc, priority, due\_date, status) | ✓ | ✓ (только свои) | ✓ (только свои) | ✗ |
| Менять статус задачи | ✓ | ✓ (только свои) | ✓ (только свои) | ✗ |
| Комментировать | ✓ | ✓ | ✓ | ✓ (только где observer) |
| **Мягко удалить задачу** | **✓ (любую)** | **✓ (только свои)** | **✓ (только свои)** | ✗ |
| **Восстановить удалённую задачу** | ✓ | ✗ | ✗ | ✗ |
| **Видеть корзину** | ✓ | ✗ | ✗ | ✗ |
| Видеть список пользователей | ✓ | ✓ (просмотр) | ✗ | ✗ |
| Менять роль пользователя | ✓ | ✗ | ✗ | ✗ |
| Активировать/деактивировать пользователя | ✓ | ✗ | ✗ | ✗ |
| Приглашать пользователей | ✓ | ✗ | ✗ | ✗ |
| Добавлять/убирать наблюдателей | ✓ | ✓ | ✓ | ✗ |

**Сноска под матрицей:**

«Мягко удалить задачу может Admin (любую) или автор задачи (только свою, независимо от роли). Восстановить — только Admin. Поле `deleted_by_id` заполняется ID того, кто удалил (Admin или автор).»

Любой не-Observer может добавлять/убирать наблюдателей на любой доступной ему задаче (как assignee / author / observer / admin / manager).

### 3.5 Зафиксированные правила

- Деактивированный пользователь **не может войти** (сообщение: «Неверный логин или пароль»)

- При деактивации **все активные сессии** пользователя инвалидируются (DELETE FROM `sessions`)

- Middleware `EnsureUserIsActive` проверяет `is_active` на каждом запросе

- Observer **получает уведомления** по задачам, где он observer

- **Нельзя назначить Observer'а исполнителем** (UI + серверная валидация в `TaskService::assign()`)

- **Автор задачи может назначить себя исполнителем** — разрешено

- **Мягкое удаление задачи** доступно Admin и автору задачи. Автор может удалить свою задачу в **любом статусе** (включая `in_progress` и `review`). Восстановление — только Admin.

## 4. Функциональные требования

### 4.1 Аутентификация и профиль

- Регистрация, вход, выход, восстановление пароля (Breeze)

- Email-верификация включена

- **Регистрация через **`/register`** → роль **`observer` (всегда)

- **Локаль при регистрации:** auto-detect из `Accept-Language` (fallback: `en`)

- Страница профиля: имя, email, пароль, язык (`ru` | `en`)

- Удаление аккаунта (`DELETE /profile`): **запрещено**, если пользователь — последний активный Admin

### 4.2 Управление пользователями

- **Доступ:** Admin (полный), Manager (только просмотр списка)

- Список пользователей: фильтр по роли, по `is_active`, поиск по email/name

- **Admin может:**

  - Менять роль (с учётом правил из 3.2)

  - Активировать/деактивировать

  - Приглашать новых (invite-flow, см. 4.3)

- **Manager:** видит список **без кнопок редактирования** (включая Admin'ов)

- **Защита последнего админа** — универсальный хелпер `UserService::ensureNotLastAdmin()`

- **Ошибка при понижении в Observer:**

  - Если у пользователя есть задачи → показываем список блокирующих задач со ссылками (Task \#123 «Название», статус, роль пользователя в задаче)

  - Action-кнопки: «Открыть задачу» (переход на `/tasks/{task}`) — где Admin может закрыть/переназначить

### 4.3 Invite-flow

#### Invite-flow

- **Кто:** только Admin

- **Что создаётся:** запись в `invitations` (email, role, token, expires\_at, created\_by\_id)

- **Email:** письмо со ссылкой `{APP_URL}/invitations/{token}`

- **Срок жизни токена:** 7 дней (env: `INVITATION_TTL_DAYS=7`)

- **Приглашение может содержать любую роль**, включая `admin`

- **Пользователь по ссылке:**

  - Устанавливает пароль (name подтягивается из invite или вводится вручную)

  - Email считается верифицированным (`email_verified_at = now()`)

  - Попадает на дашборд с назначенной ролью

- **Ошибки:**

  - Email уже зарегистрирован → «Пользователь с этим email уже существует»

  - Приглашение истекло → «Приглашение истекло, попросите Admin'а выслать новое»

  - Приглашение уже принято → «Приглашение уже принято»

- **Отзыв:** Admin может удалить непринятое приглашение (`DELETE /admin/invitations/{invitation}`)

#### Обработка «Admin ошибся с ролью при invite»

- **Если пользователь ещё Observer** → `PATCH /admin/users/{user}/role` → любая роль (**работает**)

- **Если пользователь уже Executor/Manager** → `PATCH /admin/users/{user}/role` → любая кроме Observer (**работает**)

- **Необратимый случай:** если пользователь уже начал работать (есть задачи) → понизить до Observer **нельзя**. Это осознанное ограничение.

#### Регистрация через `/register`

- Остаётся открытой — любой может зарегистрироваться как **Observer**

- В Phase 2 — можно закрыть (invite-only)

### 4.4 Задачи

- **Поля:** `title`, `description`, `status`, `priority`, `author_id`, `assignee_id` (nullable), `due_date` (nullable), `deleted_at`, `deleted_by_id`

- **Статусы** (`TaskStatus` enum): `draft`, `new`, `in_progress`, `review`, `done`, `cancelled`

  - `draft` — **виден только автору + Admin'у** (личная работа)

  - `new` — опубликована, ждёт исполнителя

  - `in_progress` — исполнитель взял в работу

  - `review` — исполнитель сдал, автор проверяет

  - `done` — завершена

  - `cancelled` — отменена

- **Приоритеты** (`TaskPriority` enum): `low`, `normal`, `high`, `critical`

- **CRUD:** роуты — см. раздел 7

- **Видимость задач по ролям:**

| **Роль** | **Видит** |
| :-: | :-: |
| Admin | Все задачи (включая чужие draft) |
| Manager | Все, **кроме чужих draft** |
| Executor | Свои draft + задачи, где author/assignee/observer |
| Observer | Только задачи, где observer |

- **Назначение исполнителя:**

  - Автор может назначить себя исполнителем (self-assign)

  - Нельзя назначить Observer'а (серверная валидация)

  - Executor может назначить любого не-Observer'а исполнителем

- **Фильтры в списке:** статус, приоритет, вкладки «Все / Мои / Назначенные / Наблюдаю», поиск по title и description

- **Сортировка:** `created_at DESC` (дефолт), `due_date ASC`, `priority DESC`

- **Пагинация:** 20 задач на страницу

### 4.5 Комментарии

- **Поля:** `task_id`, `user_id`, `parent_id` (nullable), `body`, `deleted_at`

- **Ветвление:** до 3 уровней; глубже — страница `/comments/{comment}/thread`

- **Создание комментариев запрещено для задач в статусе **`draft` (только после публикации в `new`)

- **Удаление:** soft delete, автор или Admin

  - При удалении родителя ответы остаются («\[Комментарий удалён\]»)

- **Редактирование:** не предусмотрено

- **Ответ на удалённый комментарий:** запрещено

- **Eager loading:** обязательно `with('children.children')`

### 4.6 Мягкое удаление задач

- `SoftDeletes` + `deleted_by_id` (FK `users`, nullable)

- **Кто удаляет:** Admin (любую) или автор (только свою)

- **Кто восстанавливает:** только Admin

- **Автор может удалить свою задачу в любом статусе** (`draft`, `new`, `in_progress`, `review`, `done`, `cancelled`)

- **Поле **`deleted_by_id`**:** заполняется ID удалившего (Admin или автор)

- **Корзина:** `/admin/tasks/trash` — только Admin

- **Восстановление:** `POST /admin/tasks/{id}/restore` — только Admin

- **В обычном списке** удалённые задачи не отображаются

- `scopeActive()` **не создаём**

- **При попытке открыть удалённую задачу** (например, из старого уведомления) → сообщение «Задача была удалена» (не 404)

### 4.7 Наблюдатели

- Pivot-таблица `task_observers(task_id, user_id)`

- **Кто добавляет/убирает:** Admin, Manager

- **Как:** на странице задачи — панель «Наблюдатели», dropdown с поиском, кнопка «Добавить», крестик «Убрать»

- **Observer видит только те задачи**, где он в таблице

- **Observer получает уведомления** по этим задачам

- **Роуты:** `POST /tasks/{task}/observers`, `DELETE /tasks/{task}/observers/{user}`

### 4.8 Уведомления (in-app)

- **Канал:** только `database` (in-app)

- Все уведомления реализуют `ShouldQueue`, отправляются через Redis (Horizon)

- **4 класса:**

  - `TaskAssignedNotification` — «Вам назначили задачу»

  - `CommentAddedNotification` — «Новый комментарий на задаче, где вы author/assignee/observer»

  - `CommentRepliedNotification` — «Ответ на ваш комментарий»

  - `TaskStatusChangedNotification` — «Смена статуса задачи, где вы author/assignee/observer»

- **Правила:**

  - Не уведомлять автора действия

  - Дедупликация: одно уведомление, даже если пользователь и author, и assignee, и observer

- **UI:** колокольчик со счётчиком, dropdown последних 10, страница `/notifications`, «Отметить прочитанным»

- **Обновление счётчика:** при перезагрузке (WebSocket — Phase 2)

- **Клик по уведомлению об удалённой задаче** → «Задача была удалена» (не 404)

### 4.9 Activity log

- Пакет `spatie/laravel-activitylog`

- **Логируются:** создание задачи, смена статуса, смена исполнителя, мягкое удаление (с указанием кто удалил), восстановление, добавление/удаление комментария, смена роли, деактивация/активация, удаление приглашения

- **UI:** `/tasks/{task}/history` — таймлайн

### 4.10 Локализация (RU / EN)

- Все строки через `__()`

- Файлы: `lang/ru/*.php`, `lang/en/*.php`

- Middleware `SetLocale` — `users.locale` → fallback `en`

- **При регистрации:** локаль из `Accept-Language`

- Переключатель в шапке (POST → `users.locale`, редирект назад)

- Контент в БД **не переводится**

### 4.11 Файлы и изображения (Phase 2 — не в MVP)

- `spatie/laravel-medialibrary`

- Прикрепление к задачам и комментариям

- Генерация миниатюр

## 5. Нефункциональные требования

### 5.1 Архитектура (SOLID)

- Тонкие контроллеры: `authorize()` → сервис → ответ

- Бизнес-логика в `app/Services/`

- Валидация в Form Requests

- Авторизация в Policies

- Побочные эффекты через Events + Listeners

- Статусы и приоритеты — Enums (PHP 8.4)

- Роли — spatie (НЕ enum)

- Не используем: Repository pattern, DTO на каждый чих

### 5.2 Тестирование

- **Целевое количество:** 30-40 тестов

- **Feature-тесты (приоритет):**

  - Аутентификация → Observer при регистрации

  - Деактивация → logout, повторный вход невозможен

  - Защита последнего админа

  - Понижение в Observer при наличии задач → ошибка со списком блокирующих

  - Повышение Observer → любая роль работает

  - Назначение Observer'а исполнителем → ошибка

  - Self-assign автором работает

  - Manager не видит чужие draft'ы

  - Комментарий к draft'у запрещён

  - Invite-flow: создание, принятие, истечение, повторное принятие

  - TaskPolicy: все 17 строк матрицы

  - **Мягкое удаление:**

    - Admin удаляет любую задачу → успех

    - Автор удаляет свою задачу → успех

    - Автор пытается удалить чужую задачу → отказ

    - `deleted_by_id` заполняется корректно в обоих случаях

    - Автор удаляет задачу в статусе `in_progress` → успех

  - **Восстановление:** только Admin; автор получает отказ

  - **Открытие удалённой задачи** → «Задача была удалена»

  - Комментарии: 3 уровня, удаление с сохранением детей

  - Observer видит только свои задачи

  - Уведомления: 4 типа, дедупликация, не уведомлять автора действия

  - Смена локали

- **Unit-тесты:**

  - `TaskStatus` (`label()`, `color()`, `isFinal()`)

  - `TaskPriority`

  - `TaskService::assign()` (валидация роли)

  - `TaskService::softDelete()` (права Admin vs Author)

  - `UserService::ensureNotLastAdmin()`

  - `UserService::hasAnyTasks()`

### 5.3 CI (GitHub Actions)

- On push + PR

- Jobs: `lint` (pint --test), `stan` (larastan), `test` (pest + MySQL service)

- Бейджи в README

### 5.4 Docker

- 9 сервисов: app, nginx, db, redis, horizon, scheduler, node, mailpit, adminer

- **Порт nginx: 8080**

- `restart: unless-stopped` на всех долгоживущих сервисах

- Makefile: `make up`, `down`, `bash`, `migrate`, `test`, `build`

### 5.5 UI/UX

- **Стиль:** плоский, современный, тёмная тема

- **Вдохновение:** Xbox 360 blades, Linear

- **Навигация:** вкладки как отдельные роуты (`/dashboard`, `/tasks`, `/users`). Полная перезагрузка. Phase 2 — Alpine.js для плавности

- **Адаптивность:** десктоп-фокус, на мобильных — бургер-меню

- **Вёрстка:** через AI-инструменты + ручная адаптация

### 5.6 Безопасность

- `password.confirm` на destructive actions:

  - `DELETE /profile`

  - `PATCH /admin/users/{user}/role`

  - `PATCH /admin/users/{user}/status`

  - `DELETE /tasks/{task}` — **только когда удаляет Admin** (автор удаляет свою задачу без подтверждения)

- **Rate limiting:**

  - Login — `throttle:5,1`

  - Comment creation — `throttle:10,1`

  - Task creation — `throttle:20,1`

  - Invitation creation — `throttle:5,1`

- **Session invalidation** при деактивации

- CSRF, XSS, SQL injection — Laravel из коробки

## 6. Модель данных

### users

| **Поле** | **Тип** | **Описание** |
| :-: | :-: | :-: |
| id | bigint PK |  |
| name | varchar(255) |  |
| email | varchar(255) UNIQUE |  |
| password | varchar(255) |  |
| locale | varchar(2) | `ru` | `en`, default `en` |
| is\_active | boolean | default `true` |
| email\_verified\_at | timestamp nullable |  |
| remember\_token | varchar(100) nullable |  |
| timestamps |  |  |

### Spatie-таблицы

`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`

### tasks

| **Поле** | **Тип** | **Описание** |
| :-: | :-: | :-: |
| id | bigint PK |  |
| title | varchar(255) |  |
| description | text nullable |  |
| status | varchar(20) | `draft` | `new` | `in_progress` | `review` | `done` | `cancelled` |
| priority | varchar(20) | `low` | `normal` | `high` | `critical`, default `normal` |
| author\_id | bigint FK users |  |
| assignee\_id | bigint FK users nullable |  |
| due\_date | date nullable |  |
| deleted\_at | timestamp nullable | SoftDeletes |
| deleted\_by\_id | bigint FK users nullable | кто удалил (Admin или автор) |
| timestamps |  |  |

**Индексы:** `(status, deleted_at)`, `(assignee_id, deleted_at)`, `(author_id, deleted_at)`, `due_date`

### comments

| **Поле** | **Тип** | **Описание** |
| :-: | :-: | :-: |
| id | bigint PK |  |
| task\_id | bigint FK tasks |  |
| user\_id | bigint FK users |  |
| parent\_id | bigint FK comments nullable |  |
| body | text |  |
| deleted\_at | timestamp nullable | SoftDeletes |
| timestamps |  |  |

**Индексы:** `(task_id, parent_id, deleted_at)`

### task\_observers

| **Поле** | **Тип** | **Описание** |
| :-: | :-: | :-: |
| id | bigint PK |  |
| task\_id | bigint FK tasks |  |
| user\_id | bigint FK users |  |
| timestamps |  |  |

**Уникальный индекс:** `(task_id, user_id)`

### invitations

| **Поле** | **Тип** | **Описание** |
| :-: | :-: | :-: |
| id | bigint PK |  |
| email | varchar(255) |  |
| role | varchar(50) | `admin` | `manager` | `executor` | `observer` |
| token | varchar(64) UNIQUE | random |
| created\_by\_id | bigint FK users |  |
| accepted\_at | timestamp nullable |  |
| expires\_at | timestamp |  |
| timestamps |  |  |

**Индексы:** `(token)`, `(email)`, `(expires_at)`

### notifications, activity\_log

Генерируются Laravel / spatie.

## 7. Страницы и контроллеры

### Auth (Breeze — без изменений)

Стандартные роуты Breeze: `/login`, `/register`, `/logout`, `/forgot-password`, `/reset-password/{token}`, `/verify-email`, `/confirm-password`.

### Profile (Breeze + правки)

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/profile` | `ProfileController@edit` | Auth |
| PATCH | `/profile` | `ProfileController@update` | Auth |
| DELETE | `/profile` | `ProfileController@destroy` | Auth (не последний Admin) |

### Dashboard

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/` | `DashboardController@index` | Auth |

### Tasks

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/tasks` | `TaskController@index` | Auth (через scopeVisibleTo) |
| GET | `/tasks/create` | `TaskController@create` | Admin, Manager, Executor |
| POST | `/tasks` | `TaskController@store` | Admin, Manager, Executor |
| GET | `/tasks/{task}` | `TaskController@show` | Через TaskPolicy |
| GET | `/tasks/{task}/edit` | `TaskController@edit` | Author + Admin |
| PUT | `/tasks/{task}` | `TaskController@update` | Author + Admin |
| PATCH | `/tasks/{task}/status` | `TaskStatusController@update` | Author, Assignee, Admin |
| **DELETE** | `/tasks/{task}` | `TaskController@destroy` | **Admin или Author (через TaskPolicy)** |
| GET | `/tasks/{task}/history` | `TaskHistoryController@index` | Через TaskPolicy |

### Admin — Task Trash

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/admin/tasks/trash` | `Admin\TaskTrashController@index` | Admin |
| POST | `/admin/tasks/{id}/restore` | `Admin\TaskTrashController@restore` | Admin |

### Comments

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| POST | `/tasks/{task}/comments` | `CommentController@store` | Auth + видит задачу + не draft |
| DELETE | `/comments/{comment}` | `CommentController@destroy` | Автор, Admin |
| GET | `/comments/{comment}/thread` | `CommentThreadController@show` | Auth + видит задачу |

### Observers

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| POST | `/tasks/{task}/observers` | `ObserverController@store` | Admin, Manager |
| DELETE | `/tasks/{task}/observers/{user}` | `ObserverController@destroy` | Admin, Manager |

### Notifications

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/notifications` | `NotificationController@index` | Auth |
| PATCH | `/notifications/{id}` | `NotificationController@markAsRead` | Владелец |
| POST | `/notifications/mark-all-read` | `NotificationController@markAllAsRead` | Auth |

### Users (Admin/Manager)

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/users` | `UserController@index` | Admin, Manager |

### Admin — User Management

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| PATCH | `/admin/users/{user}/role` | `Admin\UserRoleController@update` | Admin |
| PATCH | `/admin/users/{user}/status` | `Admin\UserStatusController@update` | Admin |

### Invitations

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| GET | `/admin/invitations` | `Admin\InvitationController@index` | Admin |
| GET | `/admin/invitations/create` | `Admin\InvitationController@create` | Admin |
| POST | `/admin/invitations` | `Admin\InvitationController@store` | Admin |
| DELETE | `/admin/invitations/{invitation}` | `Admin\InvitationController@destroy` | Admin |
| GET | `/invitations/{token}` | `InvitationAcceptController@show` | Гость (по токену) |
| POST | `/invitations/{token}` | `InvitationAcceptController@store` | Гость (по токену) |

### Locale

| **Метод** | **URL** | **Действие** | **Доступ** |
| :-: | :-: | :-: | :-: |
| POST | `/locale/{locale}` | `LocaleController@update` | Auth |

## 8. Модели Eloquent (ключевые методы)

### User

- `roles()` (Spatie)

- `tasksAsAuthor()`, `tasksAsAssignee()`

- `observedTasks()` (belongsToMany через task\_observers)

- `comments()`

- `notifications()`

- `invitationsCreated()`

- `hasAnyTasks(): bool` — есть ли хоть одна задача (author/assignee, включая soft-deleted)

- `isLastAdmin(): bool`

### Task

- `author()`, `assignee()`

- `observers()` (belongsToMany User)

- `comments()` (hasMany Comment)

- `deletedBy()` (belongsTo User, FK `deleted_by_id`) — может быть Admin или автор

- `scopeVisibleTo(User $user)` — с логикой по ролям (см. 4.4)

- `scopeMine(User $user)` — где author или assignee

- `scopeNotDraft()` — для Manager-фильтра

### Comment

- `task()`, `user()`, `parent()`, `children()`

- `scopeRoot()`

- `depth()`

### Invitation

- `createdBy()`

- `isExpired()`, `isAccepted()`

## 9. Enum'ы, Policies, Services, Events, Notifications

### Enum'ы

- `TaskStatus` (`draft`, `new`, `in_progress`, `review`, `done`, `cancelled`) — `label()`, `color()`, `isFinal()`

- `TaskPriority` (`low`, `normal`, `high`, `critical`) — `label()`, `color()`

### Policies

- `TaskPolicy`:

  - `viewAny` — все авторизованные

  - `view` — через `scopeVisibleTo`

  - `create` — Admin, Manager, Executor

  - `update` — Admin или автор

  - `delete` — `return $user->hasRole('admin') || $user->id === $task->author_id;`

  - `restore`, `forceDelete` — только Admin

  - `changeStatus` — Admin, Author, Assignee

- `CommentPolicy` — `create` (не draft), `delete` (автор, Admin)

- `UserPolicy` — `viewAny`, `updateRole`, `updateStatus`

- `InvitationPolicy` — `viewAny`, `create`, `delete`

- `ObserverPolicy` — `attach`, `detach`

### Services

- `TaskService` — `create`, `update`, `changeStatus`, `assign`, `softDelete` (с проверкой прав Admin/Author), `restore`

- `CommentService` — `create`, `delete`

- `UserService` — `updateRole()` (с проверкой `hasAnyTasks()` при понижении в Observer), `deactivate`, `activate`, `ensureNotLastAdmin()`, `hasAnyTasks()`

- `InvitationService` — `create`, `accept`, `revoke`, `validateToken`

### Events + Listeners

- `TaskAssigned` → `SendTaskAssignedNotification`

- `TaskStatusChanged` → `SendTaskStatusChangedNotification`

- `CommentAdded` → `SendCommentAddedNotification`

- `CommentReplied` → `SendCommentRepliedNotification`

### Notifications

- `TaskAssignedNotification` (ShouldQueue, database)

- `CommentAddedNotification`

- `CommentRepliedNotification`

- `TaskStatusChangedNotification`

## 10. Чек-лист MVP

- ☐ Проект запускается одной командой на чистой машине с Docker

- ☐ Все сценарии матрицы доступа покрыты Feature-тестами

- ☐ CI зелёный на `main`

- ☐ README: описание, стек, скриншоты, матрица доступа, инструкция запуска, «осознанные решения»

- ☐ Есть `docs/RUNBOOK.md`, `docs/SPEC.md`, `docs/ARCHITECTURE.md`, `docs/ADR/*.md`

- ☐ Есть `DemoSeeder` для быстрой проверки и скриншотов

## 11. Что НЕ входит в MVP (TBD для v1.2+)

- Загрузка файлов (`spatie/laravel-medialibrary`)

- Реалтайм-уведомления (WebSocket / Reverb)

- Email-уведомления (только in-app)

- Страница настроек приглашений (TTL и т.д.)

- Продвинутое управление ролями Manager'ом

- Подзадачи, теги, time-tracking

- Массовые операции (bulk)

- Экспорт в CSV/PDF

- REST API

- Alpine.js-анимации

- Закрытие `/register` (invite-only)

- Отзыв активных сессий с отдельной страницы

- **Уведомление assignee'я при удалении задачи автором** (сейчас — без уведомления)

- «Undo» для удаления задач

- Светлая тема

- Автоматическая смена статусов (workflow): e.g. assignee moved to review -> auto-assign status review
