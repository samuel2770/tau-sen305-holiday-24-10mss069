<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PostService
{
    /**
     * Create a new blog post with optional featured image upload.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $author, array $data, ?UploadedFile $image = null): Post
    {
        $status = $data['status'];
        $imagePath = $image ? $image->store('posts', 'public') : null;

        return Post::create([
            'user_id' => $author->id,
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => Post::generateUniqueSlug($data['title']),
            'body' => $data['body'],
            'featured_image' => $imagePath,
            'status' => $status,
            'published_at' => $status === Post::STATUS_PUBLISHED ? now() : null,
        ]);
    }

    /**
     * Update an existing blog post and manage featured image replacement/removal.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Post $post, array $data, ?UploadedFile $image = null, bool $removeImage = false): Post
    {
        $payload = [];

        foreach (['category_id', 'title', 'body', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if (isset($payload['title']) && $payload['title'] !== $post->title) {
            $payload['slug'] = Post::generateUniqueSlug($payload['title'], $post->id);
        }

        if (isset($payload['status'])) {
            $payload['published_at'] = $payload['status'] === Post::STATUS_PUBLISHED
                ? ($post->published_at ?? now())
                : null;
        }

        if ($removeImage && $post->featured_image) {
            Storage::disk('public')->delete($post->featured_image);
            $payload['featured_image'] = null;
        }

        if ($image) {
            if ($post->featured_image) {
                Storage::disk('public')->delete($post->featured_image);
            }
            $payload['featured_image'] = $image->store('posts', 'public');
        }

        $post->update($payload);

        return $post->fresh(['user', 'category']);
    }

    /**
     * Delete a blog post and its stored featured image if present.
     */
    public function delete(Post $post): void
    {
        if ($post->featured_image) {
            Storage::disk('public')->delete($post->featured_image);
        }

        $post->delete();
    }
}
