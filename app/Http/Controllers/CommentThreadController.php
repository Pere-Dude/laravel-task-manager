<?php

namespace App\Http\Controllers;

use App\Exceptions\CommentDepthExceededException;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommentThreadController extends Controller
{
    public function show(Comment $comment): View
    {
        $this->authorize('view', $comment->task);
        $comment->load([
            'user', 'task',
            'children' => fn ($q) => $q->getQuery()->withTrashed()->with([
                'user',
                'children' => fn ($q) => $q->getQuery()->withTrashed()->with([
                    'user',
                    'children' => fn ($q) => $q->getQuery()->withTrashed()->with('user'),
                ]),
            ]),
        ]);

        return view('comments.thread', compact('comment'));
    }

    public function store(StoreCommentRequest $request, Comment $comment, CommentService $service): RedirectResponse
    {
        try {
            $service->create($comment->task, $request->user(), $request->validated(), maxDepth: 999);
        } catch (CommentDepthExceededException) {
            return back()->withInput()->withErrors(['parent_id' => __('comment.depth_exceeded')]);
        }

        return back()->with('success', __('comment.created_success'));
    }
}
