<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->getTask();
        if (!$task) {
            return false;
        }

        return $this->user()->can('create', [Comment::class, $task]);
    }

    public function rules(): array
    {
        $task = $this->getTask();

        return [
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('comments', 'id')->where('task_id', $task?->id),
            ],
        ];
    }

    private function getTask(): ?Task
    {
        if ($task = $this->route('task')) {
            return $task;
        }
        
        if ($comment = $this->route('comment')) {
            return $comment->task;
        }

        return null;
    }
}
