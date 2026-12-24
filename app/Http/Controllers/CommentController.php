<?php

namespace App\Http\Controllers;

use App\Exceptions\CommentDepthExceededException;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Task;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Task $task, CommentService $service): RedirectResponse
    {
        try {
            $service->create($task, $request->user(), $request->validated());
        } catch (CommentDepthExceededException) {
            return back()->withInput()->withErrors(['parent_id' => __('comment.depth_exceeded')]);
        }

        return back()->with('success', __('comment.created_success'));
    }

    public function destroy(Request $request, Comment $comment, CommentService $service): RedirectResponse
    {
        $this->authorize('delete', $comment);
        $service->delete($comment, $request->user());

        return back()->with('success', __('comment.deleted_success'));
    }
}
