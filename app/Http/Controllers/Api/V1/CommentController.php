<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Add a comment to a published post.
     */
    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        abort_unless($post->status === Post::STATUS_PUBLISHED, 403, 'Comments can only be added to published posts.');

        $comment = $post->comments()->create([
            'user_id' => $request->user('api')->id,
            'body' => $request->validated('body'),
        ]);

        $comment->load('user');

        return (new CommentResource($comment))
            ->additional(['message' => 'Comment created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Delete a comment owned by the authenticated JWT user.
     */
    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        Gate::forUser($request->user('api'))->authorize('delete', $comment);

        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted successfully.',
        ], 200);
    }
}
