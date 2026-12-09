# ADR 003: SoftDeletes для задач, а не флаг `is_active`

## Статус
Принято (2026-12-04)

## Контекст

В ТЗ v0.3 было противоречие: в одном разделе `is_active (soft delete)`, в другом `SoftDeletes + deleted_by_id`.
Нужно выбрать один подход.

## Решение

Используем **`SoftDeletes` trait** (Laravel-native) + колонку `deleted_by_id`.

- `deleted_at` — nullable timestamp, управляется автоматически
- `deleted_by_id` — FK `users`, заполняется при удалении (Admin или автор)
- Методы: `$task->delete()`, `$task->restore()`, `$task->trashed()`
- Скоупы: `Task::withTrashed()`, `Task::onlyTrashed()` — встроены

## Альтернативы

### Альтернатива 1: `is_active` (boolean флаг)
```php
Schema::table('tasks', fn(Blueprint $t) => $t->boolean('is_active')->default(true));
// фильтрация: Task::where('is_active', true)