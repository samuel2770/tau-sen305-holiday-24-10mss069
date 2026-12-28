<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogApiTest extends TestCase
{
    use RefreshDatabase;

    private function authHeadersFor(User $user): array
    {
        $token = Auth::guard('api')->login($user);
        Auth::forgetGuards();
        app('tymon.jwt')->unsetToken();

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_public_can_list_categories_and_filter_paginated_published_posts(): void
    {
        $tech = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $security = Category::factory()->create(['name' => 'Security', 'slug' => 'security']);
        $author = User::factory()->create();

        Post::factory()->published()->for($author)->for($tech)->create([
            'title' => 'Laravel Routing Guide',
        ]);
        Post::factory()->published()->for($author)->for($security)->create([
            'title' => 'JWT Security Best Practices',
        ]);
        Post::factory()->draft()->for($author)->for($tech)->create([
            'title' => 'Hidden Draft Article',
        ]);

        $this->getJson('/api/v1/categories')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/posts')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['title' => 'Hidden Draft Article']);

        $this->getJson('/api/v1/posts?category=technology&search=Routing')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Laravel Routing Guide');
    }

    public function test_public_can_view_published_post_and_receives_404_for_missing_post(): void
    {
        $post = Post::factory()->published()->create();
        Comment::factory()->for($post)->create(['body' => 'Great write-up!']);

        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.comments.0.body', 'Great write-up!');

        $this->getJson('/api/v1/posts/999999')->assertStatus(404);
    }

    public function test_authenticated_user_can_create_post_with_featured_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $category = Category::factory()->create();

        // Unauthenticated fails with 401
        $this->postJson('/api/v1/posts', [])->assertStatus(401);

        // Invalid payload fails with 422
        $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/posts', ['title' => 'ab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id', 'title', 'body', 'status']);

        // Valid creation with image upload succeeds with 201
        $image = UploadedFile::fake()->image('banner.jpg', 800, 400);
        $response = $this->withHeaders($this->authHeadersFor($user))
            ->post('/api/v1/posts', [
                'category_id' => $category->id,
                'title' => 'API Post With Featured Image',
                'body' => 'This is a detailed body for the API post created in tests.',
                'status' => Post::STATUS_PUBLISHED,
                'featured_image' => $image,
            ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'API Post With Featured Image')
            ->assertJsonPath('data.status', 'published');

        $post = Post::firstOrFail();
        $this->assertNotNull($post->featured_image);
        Storage::disk('public')->assertExists($post->featured_image);
    }

    public function test_only_post_owner_can_update_or_delete_post(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $imagePath = UploadedFile::fake()->image('old.png')->store('posts', 'public');

        $post = Post::factory()->published()->for($owner)->create([
            'featured_image' => $imagePath,
        ]);

        // Non-owner receives 403 Forbidden on PUT/PATCH and DELETE
        $this->withHeaders($this->authHeadersFor($otherUser))
            ->patchJson("/api/v1/posts/{$post->id}", ['title' => 'Hijacked Title'])
            ->assertStatus(403);

        $this->withHeaders($this->authHeadersFor($otherUser))
            ->deleteJson("/api/v1/posts/{$post->id}")
            ->assertStatus(403);

        // Owner can PATCH update
        $this->withHeaders($this->authHeadersFor($owner))
            ->patchJson("/api/v1/posts/{$post->id}", ['title' => 'Updated By Owner'])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated By Owner');

        // Owner can DELETE and removes stored image
        $this->withHeaders($this->authHeadersFor($owner))
            ->deleteJson("/api/v1/posts/{$post->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_authenticated_users_can_comment_and_only_owner_can_delete_comment(): void
    {
        $postOwner = User::factory()->create();
        $commenter = User::factory()->create();
        $intruder = User::factory()->create();

        $publishedPost = Post::factory()->published()->for($postOwner)->create();
        $draftPost = Post::factory()->draft()->for($postOwner)->create();

        // Unauthenticated cannot comment
        $this->postJson("/api/v1/posts/{$publishedPost->id}/comments", ['body' => 'Hello'])
            ->assertStatus(401);

        // Cannot comment on a draft post
        $this->withHeaders($this->authHeadersFor($commenter))
            ->postJson("/api/v1/posts/{$draftPost->id}/comments", ['body' => 'Draft comment'])
            ->assertStatus(403);

        // Comment on published post returns 201
        $create = $this->withHeaders($this->authHeadersFor($commenter))
            ->postJson("/api/v1/posts/{$publishedPost->id}/comments", [
                'body' => 'Very helpful post!',
            ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.body', 'Very helpful post!');

        $commentId = $create->json('data.id');

        // Intruder gets 403 Forbidden when deleting another user's comment
        $this->withHeaders($this->authHeadersFor($intruder))
            ->deleteJson("/api/v1/comments/{$commentId}")
            ->assertStatus(403);

        // Comment owner deletes successfully with 200
        $this->withHeaders($this->authHeadersFor($commenter))
            ->deleteJson("/api/v1/comments/{$commentId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('comments', ['id' => $commentId]);
    }
}
