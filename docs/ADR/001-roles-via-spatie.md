# ADR 001: Роли через spatie/laravel-permission, а не через enum

## Статус
Принято (2026-12-04)

## Контекст

В TaskFlow 4 роли: `admin`, `manager`, `executor`, `observer`. **Строго одна роль на пользователя.**
Нужен механизм: `$user->hasRole('admin')`, `$user->hasAnyRole(['admin', 'manager'])`, `$user->role('admin')` (scope).

## Решение

Используем пакет **`spatie/laravel-permission`**. Роли хранятся в БД (`roles` таблица), связь через `model_has_roles`.
Инвариант «одна роль» обеспечивается через `$user->syncRoles([$role])` — **не** `assignRole`.

## Альтернативы

### Альтернатива 1: Enum `UserRole` + колонка `users.role`
```php
enum UserRole: string { case Admin = 'admin'; ... }
// users.role = 'admin'