<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property TaskStatus $status
 * @property TaskPriority $priority
 * @property int $author_id
 * @property int|null $assignee_id
 * @property Carbon|null $due_date
 * @property Carbon|null $deleted_at
 * @property int|null $deleted_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $author
 * @property-read User|null $assignee
 * @property-read User|null $deletedBy
 * @property-read Collection<int, Comment> $comments
 * @property-read Collection<int, User> $observers
 */
class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'author_id',
        'assignee_id',
        'due_date',
        'deleted_by_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function observers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_observers');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasRole('manager')) {
            return $query->where(
                fn ($q) => $q->where('status', '!=', TaskStatus::Draft)
                    ->orWhere('author_id', $user->id)
            );
        }

        if ($user->hasRole('executor')) {
            return $query->where(
                fn ($q) => $q->where('author_id', $user->id)
                    ->orWhere('assignee_id', $user->id)
                    ->orWhereHas('observers', fn ($q) => $q->where('users.id', $user->id))
            );
        }

        return $query->whereHas('observers', fn ($q) => $q->where('users.id', $user->id));
    }

    public function scopeMine(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->where('author_id', $user->id)->orWhere('assignee_id', $user->id));
    }

    public function scopeNotDraft(Builder $query): Builder
    {
        return $query->where('status', '!=', TaskStatus::Draft);
    }

    public function isVisibleTo(User $user): bool
    {
        return static::visibleTo($user)->whereKey($this->id)->exists();
    }
}
