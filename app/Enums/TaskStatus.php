<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Draft = 'draft';
    case New = 'new';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return (string) __('task.status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-500',
            self::New => 'bg-blue-500',
            self::InProgress => 'bg-yellow-500',
            self::Review => 'bg-purple-500',
            self::Done => 'bg-green-500',
            self::Cancelled => 'bg-red-500'
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Draft, self::New, self::InProgress, self::Review => false,
            self::Done, self::Cancelled => true
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
