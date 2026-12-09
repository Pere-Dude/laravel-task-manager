# Architecture — TaskFlow

> Как устроен проект внутри. Что за что отвечает, как код организован, какие паттерны используются и почему.

## 1. Обзор

TaskFlow — **монолитное Laravel-приложение** с серверным рендерингом (Blade). Не SPA, не API-first. Фронтенд-интерактивность — точечно через Alpine.js.

**Слои:**

```
┌──────────────────────────────────────────────────┐
│  HTTP Layer                                      │
│  Routes → Middleware → FormRequest → Controller │
└────────────────────┬─────────────────────────────┘
                     │
┌────────────────────▼─────────────────────────────┐
│  Authorization Layer                             │
│  Policies (can user do X with resource Y?)      │
└────────────────────┬─────────────────────────────┘
                     │
┌────────────────────▼─────────────────────────────┐
│  Business Logic Layer                            │
│  Services (TaskService, UserService, ...)       │
└────────────────────┬─────────────────────────────┘
                     │
┌────────────────────▼─────────────────────────────┐
│  Data Layer                                      │
│  Eloquent Models → Database                     │
└────────────────────┬─────────────────────────────┘
                     │
┌────────────────────▼─────────────────────────────┐
│  Side Effects Layer                              │
│  Events → Listeners → Notifications → Queue     │
└──────────────────────────────────────────────────┘
```

**Принципы:**
- **Тонкие контроллеры.** Контроллер = `authorize` → вызов сервиса → возврат ответа.
- **Бизнес-логика в сервисах.** Никакой логики в контроллерах, моделях и Blade.
- **Валидация в Form Requests.** Контроллер получает уже провалидированные данные.
- **Авторизация в Policies.** Контроллер не проверяет роли напрямую — только `$this->authorize()`.
- **Побочные эффекты через Events.** Сервис делает «главное», событие — триггерит «побочное».

## 2. Структура директорий

```
app/
├── Console/
│   └── Commands/
│       └── CleanupExpiredInvitations.php
├── Enums/
│   ├── TaskStatus.php
│   └── TaskPriority.php
├── Events/
│   ├── TaskAssigned.php
│   ├── TaskStatusChanged.php
│   ├── CommentAdded.php
│   └── CommentReplied.php
├── Exceptions/
│   ├── CannotDeleteLastAdminException.php
│   ├── UserHasActiveTasksException.php
│   └── CannotAssignObserverException.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                  ← Breeze
│   │   ├── Admin/
│   │   │   ├── InvitationController.php
│   │   │   ├── TaskTrashController.php
│   │   │   ├── UserRoleController.php
│   │   │   └── UserStatusController.php
│   │   ├── CommentController.php
│   │   ├── CommentThreadController.php
│   │   ├── DashboardController.php
│   │   ├── InvitationAcceptController.php
│   │   ├── LocaleController.php
│   │   ├── NotificationController.php
│   │   ├── ObserverController.php
│   │   ├── ProfileController.php
│   │   ├── TaskController.php
│   │   ├── TaskHistoryController.php
│   │   ├── TaskStatusController.php
│   │   └── UserController.php
│   ├── Middleware/
│   │   ├── EnsureUserIsActive.php
│   │   └── SetLocale.php
│   └── Requests/
│       ├── StoreTaskRequest.php
│       ├── UpdateTaskRequest.php
│       ├── ChangeTaskStatusRequest.php
│       ├── StoreCommentRequest.php
│       ├── StoreInvitationRequest.php
│       ├── AcceptInvitationRequest.php
│       ├── UpdateUserRoleRequest.php
│       └── StoreObserverRequest.php
├── Jobs/
│   └── (появятся позже, если понадобятся background-jobs помимо notifications)
├── Listeners/
│   ├── SendTaskAssignedNotification.php
│   ├── SendTaskStatusChangedNotification.php
│   ├── SendCommentAddedNotification.php
│   └── SendCommentRepliedNotification.php
├── Models/
│   ├── User.php
│   ├── Task.php
│   ├── Comment.php
│   └── Invitation.php
├── Notifications/
│   ├── TaskAssignedNotification.php
│   ├── TaskStatusChangedNotification.php
│   ├── CommentAddedNotification.php
│   └── CommentRepliedNotification.php
├── Policies/
│   ├── TaskPolicy.php
│   ├── CommentPolicy.php
│   ├── UserPolicy.php
│   ├── InvitationPolicy.php
│   └── ObserverPolicy.php
├── Providers/
│   ├── AppServiceProvider.php
│   └── HorizonServiceProvider.php
├── Services/
│   ├── TaskService.php
│   ├── CommentService.php
│   ├── UserService.php
│   └── InvitationService.php
└── View/
    └── Components/
        ├── TaskCard.php
        ├── CommentNode.php
        ├── TaskStatusBadge.php
        ├── TaskPriorityBadge.php
        └── NotificationBell.php

resources/
├── css/
│   └── app.css
├── js/
│   ├── app.js
│   └── components/
│       ├── notification-bell.js
│       ├── observer-select.js
│       └── comment-reply.js
└── views/
    ├── layouts/
    │   ├── app.blade.php
    │   ├── guest.blade.php
    │   └── partials/
    │       ├── navbar.blade.php
    │       ├── sidebar.blade.php
    │       ├── flash.blade.php
    │       └── locale-switcher.blade.php
    ├── auth/                     ← Breeze
    ├── dashboard/
    │   └── index.blade.php
    ├── tasks/
    │   ├── index.blade.php
    │   ├── create.blade.php
    │   ├── edit.blade.php
    │   ├── show.blade.php
    │   ├── history.blade.php
    │   └── trash.blade.php
    ├── comments/
    │   ├── partials/
    │   │   └── node.blade.php
    │   └── thread.blade.php
    ├── users/
    │   ├── index.blade.php
    │   └── show.blade.php
    ├── invitations/
    │   ├── index.blade.php
    │   ├── create.blade.php
    │   └── accept.blade.php
    ├── notifications/
    │   └── index.blade.php
    └── profile/                  ← Breeze

lang/
├── en/
│   ├── auth.php
│   ├── task.php
│   ├── comment.php
│   ├── user.php
│   ├── invitation.php
│   ├── notification.php
│   ├── common.php
│   └── validation.php
└── ru/
    └── (аналогично)
```

## 3. Доменная модель (ER)

```mermaid
erDiagram
    users ||--o{ tasks : "author_id"
    users ||--o{ tasks : "assignee_id"
    users ||--o{ comments : "user_id"
    users ||--o{ task_observers : "user_id"
    users ||--o{ invitations : "created_by_id"
    users ||--o{ tasks : "deleted_by_id"
    tasks ||--o{ comments : "task_id"
    tasks ||--o{ task_observers : "task_id"
    comments ||--o{ comments : "parent_id"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string locale
        boolean is_active
        timestamp email_verified_at
    }

    tasks {
        bigint id PK
        string title
        text description
        string status
        string priority
        bigint author_id FK
        bigint assignee_id FK
        date due_date
        timestamp deleted_at
        bigint deleted_by_id FK
    }

    comments {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        bigint parent_id FK
        text body
        timestamp deleted_at
    }

    task_observers {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
    }

    invitations {
        bigint id PK
        string email
        string role
        string token UK
        bigint created_by_id FK
        timestamp accepted_at
        timestamp expires_at
    }
```

**Связи:**
- `users` → `tasks`: два отношения (author, assignee)
- `users` ↔ `tasks`: many-to-many через `task_observers`
- `comments` — self-referencing (parent_id) для дерева
- `users` ↔ `roles`: many-to-many через `model_has_roles` (Spatie), но **в коде** одна роль (`syncRoles`)

## 4. Request Flow (пример: `POST /tasks`)

```
1. Route:        POST /tasks → TaskController@store
                 ↓
2. Middleware:   auth, verified, EnsureUserIsActive
                 ↓
3. FormRequest:  StoreTaskRequest::authorize() → Policy::create
                 StoreTaskRequest::rules() → валидация
                 ↓
4. Controller:   $this->authorize('create', Task::class);
                 $task = $taskService->create($request->user(), $request->validated());
                 return redirect()->route('tasks.show', $task);
                 ↓
5. Service:      TaskService::create(User $author, array $data): Task
                   - проверка «не Observer» (на случай, если роут обойдён)
                   - создание Task
                   - event(new TaskAssigned($task)) если assignee_id задан
                 ↓
6. Event:        TaskAssigned → SendTaskAssignedNotification (Listener)
                 ↓
7. Listener:     создаёт TaskAssignedNotification, ->notify($assignee)
                 (ShouldQueue → уходит в Redis, обрабатывает Horizon)
                 ↓
8. Queue:        Horizon worker обрабатывает notification
                 ↓
9. Database:     INSERT в notifications table
```

**Что важно:**
- Контроллер — **5-10 строк**. Всё остальное — в Service, Policy, FormRequest.
- `event(...)` — единственный способ запустить побочный эффект. Не вызываем notification напрямую из сервиса.
- Notifications — **всегда** `ShouldQueue`. Это даёт async + retry + мониторинг через Horizon.

## 5. Авторизация (Policies)

**Все проверки доступа — в Policies.** Никаких `if ($user->hasRole(...))` в контроллерах или blade (кроме UI-пряток через `@can`).

### TaskPolicy

```php
public function viewAny(User $user): bool
{
    return true; // все авторизованные; фильтрация — через scopeVisibleTo
}

public function view(User $user, Task $task): bool
{
    return $task->isVisibleTo($user);
}

public function create(User $user): bool
{
    return $user->hasAnyRole(['admin', 'manager', 'executor']);
}

public function update(User $user, Task $task): bool
{
    return $user->hasRole('admin')
        || ($user->hasAnyRole(['manager', 'executor']) && $user->id === $task->author_id);
}

public function changeStatus(User $user, Task $task): bool
{
    return $user->hasRole('admin')
        || $user->id === $task->author_id
        || $user->id === $task->assignee_id;
}

public function delete(User $user, Task $task): bool
{
    return $user->hasRole('admin') || $user->id === $task->author_id;
}

public function restore(User $user, Task $task): bool
{
    return $user->hasRole('admin');
}
```

### Логика видимости — в Model, не в Policy

`Task::scopeVisibleTo(User $user)` — это **query scope**, а не boolean-проверка. Он фильтрует **список** задач. `TaskPolicy::view()` работает с **конкретной** задачей — использует `$task->isVisibleTo($user)` (метод модели).

```php
// Task.php
public function scopeVisibleTo(Builder $query, User $user): Builder
{
    if ($user->hasRole('admin')) {
        return $query;
    }

    if ($user->hasRole('manager')) {
        return $query->where(function ($q) use ($user) {
            $q->where('status', '!=', TaskStatus::Draft)
              ->orWhere('author_id', $user->id);
        });
    }

    if ($user->hasRole('executor')) {
        return $query->where(function ($q) use ($user) {
            $q->where('author_id', $user->id)
              ->orWhere('assignee_id', $user->id)
              ->orWhereHas('observers', fn($o) => $o->where('users.id', $user->id));
        });
    }

    // observer
    return $query->whereHas('observers', fn($o) => $o->where('users.id', $user->id));
}

public function isVisibleTo(User $user): bool
{
    return static::visibleTo($user)->whereKey($this->id)->exists();
}
```

## 6. Business Logic (Services)

**Все бизнес-операции — в Services.** Сервис знает «что делать», Policy знает «кто может», FormRequest знает «валидна ли форма».

### TaskService

```php
class TaskService
{
    public function create(User $author, array $data): Task
    {
        // Сервис не проверяет Policy (это уже сделано в контроллере),
        // но валидирует бизнес-инварианты
        if (isset($data['assignee_id'])) {
            $this->validateAssignee(User::find($data['assignee_id']));
        }

        $task = Task::create([
            'author_id' => $author->id,
            ...$data,
        ]);

        if ($task->assignee_id) {
            event(new TaskAssigned($task));
        }

        return $task;
    }

    public function changeStatus(Task $task, User $actor, TaskStatus $newStatus): Task
    {
        $old = $task->status;
        $task->update(['status' => $newStatus]);

        if ($old !== $newStatus) {
            event(new TaskStatusChanged($task, $old, $newStatus, $actor));
        }

        return $task;
    }

    public function assign(Task $task, User $actor, ?User $assignee): Task
    {
        if ($assignee && $assignee->hasRole('observer')) {
            throw new CannotAssignObserverException();
        }

        $oldAssignee = $task->assignee_id;
        $task->update(['assignee_id' => $assignee?->id]);

        if ($assignee && $assignee->id !== $oldAssignee) {
            event(new TaskAssigned($task));
        }

        return $task;
    }

    public function softDelete(Task $task, User $actor): void
    {
        $task->update(['deleted_by_id' => $actor->id]);
        $task->delete();
    }

    public function restore(Task $task): void
    {
        $task->restore();
        $task->update(['deleted_by_id' => null]);
    }
}
```

### UserService — критичные инварианты

```php
class UserService
{
    public function updateRole(User $target, Role $newRole, User $actor): void
    {
        // 1. Понижение в Observer — только если 0 задач
        if ($newRole->name === 'observer' && $this->hasAnyTasks($target)) {
            throw new UserHasActiveTasksException($target);
        }

        // 2. Нельзя понизить последнего Admin'а
        if ($target->hasRole('admin') && $newRole->name !== 'admin') {
            $this->ensureNotLastAdmin($target);
        }

        // 3. syncRoles (не assignRole) — обеспечивает «одну роль»
        $target->syncRoles([$newRole]);
    }

    public function hasAnyTasks(User $user): bool
    {
        return Task::withTrashed()
            ->where(fn($q) => $q
                ->where('author_id', $user->id)
                ->orWhere('assignee_id', $user->id)
            )
            ->exists();
    }

    public function ensureNotLastAdmin(User $target): void
    {
        $adminCount = User::role('admin')->where('is_active', true)->count();
        if ($target->hasRole('admin') && $adminCount <= 1) {
            throw new CannotDeleteLastAdminException();
        }
    }

    public function deactivate(User $target): void
    {
        $this->ensureNotLastAdmin($target);
        $target->update(['is_active' => false]);
        DB::table('sessions')->where('user_id', $target->id)->delete();
    }
}
```

## 7. Side Effects (Events → Listeners → Notifications)

**Правило:** Сервис **не отправляет** уведомления напрямую. Он **выстреливает событие**. Событие ловит Listener. Listener создаёт Notification.

**Зачем:**
1. **Разделение ответственности.** Сервис не знает, кто слушает.
2. **Расширяемость.** Новый побочный эффект = новый Listener, без правки сервиса.
3. **Тестируемость.** Можно подменить Listener или замокать Event.

### Карта событий

| Event | Когда | Listeners |
|---|---|---|
| `TaskAssigned` | `assignee_id` установлен/изменён | `SendTaskAssignedNotification` |
| `TaskStatusChanged` | смена `status` | `SendTaskStatusChangedNotification` |
| `CommentAdded` | создан комментарий (root или reply) | `SendCommentAddedNotification`, `SendCommentRepliedNotification` (если reply) |
| `CommentReplied` | создан ответ (parent_id != null) | `SendCommentRepliedNotification` |

### Дедупликация уведомлений

`CommentAdded` → «новый комментарий на задаче». Получатели: **author + assignee + observers** задачи, кроме автора комментария.

`CommentReplied` → «ответ на ваш комментарий». Получатель: **автор родительского комментария**, кроме автора ответа.

**Если пользователь — и author задачи, и автор родительского комментария** — он получит **два** уведомления? Нет. Дедупликация:

```php
// Listener::handle(CommentAdded $event)
$recipients = collect([$task->author, $task->assignee, ...$task->observers])
    ->filter(fn($u) => $u && $u->id !== $event->comment->user_id)
    ->unique('id'); // ← дедупликация

foreach ($recipients as $recipient) {
    $recipient->notify(new CommentAddedNotification($event->comment));
}
```

## 8. Frontend

### Стек
- **Blade** — серверный рендеринг (все страницы)
- **Tailwind v3** — стили, тёмная тема через `class="dark"` на `<html>`
- **Alpine.js** — точечная интерактивность (dropdown'ы, модалки, notification bell)

### Что на Alpine
- Notification bell (dropdown, счётчик)
- Observer-select (поиск пользователей, добавление/удаление)
- Comment reply (показать/скрыть форму ответа inline)
- Flash-сообщения (автоскрытие)
- Модалка подтверждения destructive-действий

### Чего **не** делаем на Alpine
- Загрузка данных (всё через SSR)
- Роутинг (все переходы — обычные `<a href>`)
- Сложные формы (только через POST + server-side validation)

### Blade Components

Используем **anonymous components** (`resources/views/components/*.blade.php`) для повторяющихся UI-элементов:
- `<x-task-card :task="$task" />`
- `<x-task-status-badge :status="$task->status" />`
- `<x-task-priority-badge :priority="$task->priority" />`
- `<x-comment-node :comment="$comment" :depth="0" />`
- `<x-notification-bell />`

## 9. Localization

- **Все строки** — через `__('task.created')`, `__('comment.reply')` и т.д.
- **Файлы:** `lang/en/*.php`, `lang/ru/*.php` — симметричная структура
- **Middleware `SetLocale`** — на каждом запросе выставляет `app()->setLocale($user->locale ?? 'en')`
- **Контент в БД не переводится** (задачи, комментарии — как написал пользователь)
- **Enum'ы:** метод `label()` использует `__()` — возвращает переведённую метку

```php
enum TaskStatus: string
{
    case Draft = 'draft';
    case New = 'new';
    // ...

    public function label(): string
    {
        return __('task.status.' . $this->value);
    }
}
```

## 10. Testing

### Пирамида

```
        ╱╲        E2E (нет в MVP)
       ╱  ╲
      ╱────╲     Feature (70%) — HTTP-тесты через $this->actingAs($user)->get(...)
     ╱      ╲
    ╱────────╲   Unit (30%) — чистая логика (Enums, Services)
   ╱──────────╲
```

### Что чем тестируем

| Что | Как |
|---|---|
| Policies / доступ | **Feature** — `$this->actingAs($user)->get('/tasks/{id}')->assertStatus(403)` |
| Controllers | **Feature** — POST → assertRedirect + assertDatabaseHas |
| Services | **Unit** — вызываем метод, assert exception / результат |
| Enums | **Unit** — `assertSame('Новая', TaskStatus::New->label())` |
| Blade | Не тестируем напрямую (покрывается Feature) |
| JS / Alpine | Не тестируем (вне scope) |

### Структура тестов

```
tests/
├── Feature/
│   ├── Auth/
│   │   ├── RegistrationTest.php
│   │   └── LoginTest.php
│   ├── User/
│   │   ├── UserManagementTest.php
│   │   ├── UserRoleChangeTest.php      ← здесь проверки Observer-инварианта
│   │   └── UserDeactivationTest.php
│   ├── Invitation/
│   │   ├── InvitationCreationTest.php
│   │   └── InvitationAcceptTest.php
│   ├── Task/
│   │   ├── TaskCrudTest.php
│   │   ├── TaskVisibilityTest.php      ← scopeVisibleTo
│   │   ├── TaskDeleteTest.php          ← Admin + Author + forbidden
│   │   └── TaskPolicyTest.php
│   ├── Comment/
│   │   ├── CommentCrudTest.php
│   │   └── CommentBranchingTest.php
│   └── Notification/
│       ├── TaskAssignedNotificationTest.php
│       └── NotificationDeduplicationTest.php
└── Unit/
    ├── TaskStatusTest.php
    ├── TaskPriorityTest.php
    ├── TaskServiceTest.php
    └── UserServiceTest.php
```

### Правила
- **Каждый тест — независим.** `RefreshDatabase` trait.
- **Фабрики для данных** (`TaskFactory`, `UserFactory`, `CommentFactory`).
- **Один тест — одно утверждение** (по возможности).
- **Названия:** `test_admin_can_delete_any_task`, `test_author_cannot_change_role_to_observer_with_tasks`.

## 11. Conventions

### Naming
- **Controllers:** `TaskController`, `UserRoleController` (singular + resource)
- **Services:** `TaskService`, `UserService`
- **Actions в сервисах:** глагол (`create`, `update`, `changeStatus`)
- **Events:** прошедшее время (`TaskAssigned`, `CommentAdded`)
- **Listeners:** `Send*Notification` (глагол + объект)
- **Policies:** `TaskPolicy`, `UserPolicy`
- **FormRequests:** `StoreTaskRequest`, `UpdateTaskRequest`, `ChangeTaskStatusRequest` (Store/Update + сущность + Request)

### File organization
- Один класс — один файл
- Namespace соответствует пути
- Импорты — `use` в начале, без alias (кроме конфликтов)

### Code style
- **Laravel Pint** (preset `laravel`) — автоформат
- **Larastan level 6** — статический анализ
- Строгая типизация: `declare(strict_types=1);` в новых файлах (где возможно)
- `?Type` для nullable, не `Type|null`

## 12. Anti-patterns (чего НЕ делаем)

| ❌ Не делаем | ✅ Делаем |
|---|---|
| Бизнес-логика в контроллере | Сервисы |
| `if ($user->hasRole('admin'))` в контроллере | `$this->authorize()` + Policies |
| `DB::table(...)` в контроллере | Eloquent + Models |
| Repository Pattern | Eloquent напрямую в сервисах |
| DTO на каждый чих | `$request->validated()` как array |
| `$user->assignRole()` | `$user->syncRoles()` (инвариант «одна роль») |
| Notifications прямо в сервисе | Events → Listeners → Notifications |
| `Task::where('deleted_at', null)` | `SoftDeletes` (автоматически) |
| `$task->comments()->get()` в цикле | `$task->comments()->with('children.children')->get()` |
| JSON API для веба | SSR Blade + form POST |
| Alpine для загрузки данных | Только для UI-интерактива |
| Хардкод строк на русском | `__('task.title')` |
| `dd()` в коммите | Удалить перед коммитом |
| `console.log()` в коммите | Удалить |

## 13. Известные ограничения

Документируем сознательно, чтобы не выглядело как недоделка:

- **Нет real-time.** Счётчик уведомлений обновляется при перезагрузке. WebSocket — Phase 2.
- **Нет email-уведомлений.** Только in-app. Email — Phase 2.
- **Нет API.** Только SSR. REST — Phase 2.
- **Observer не может смениться на другую роль, если у него есть задачи.** Это инвариант, не баг.
- **Нет mass-assignment ролей.** Только через `syncRoles` в `UserService`.
- **Нет undo удаления.** Только restore через Admin.
- **Draft не имеет комментариев.** Это осознанно.

## 14. Ссылки

- [SPEC.md](./SPEC.md) — что делаем (бизнес-требования)
- [RUNBOOK.md](./RUNBOOK.md) — как запускать (инфраструктура)
- [ADR/](./ADR/) — почему так (архитектурные решения)
