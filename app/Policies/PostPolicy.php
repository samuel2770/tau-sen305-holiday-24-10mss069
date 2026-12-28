<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Determine whether the user can view a post (published, or own draft).
     */
    public function view(?User $user, Post $post): bool
    {
        if ($post->status === Post::STATUS_PUBLISHED) {
            return true;
        }

        return $user !== null && $user->id === $post->user_id;
    }

    /**
     * Determine whether the user can update the post.
     */
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    /**
     * Determine whether the user can delete the post.
     */
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}
