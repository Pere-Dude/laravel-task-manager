<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return (string) __('task.priority.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'bg-gray-400',
            self::Normal => 'bg-blue-500',
            self::High => 'bg-orange-500',
            self::Critical => 'bg-red-600'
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
