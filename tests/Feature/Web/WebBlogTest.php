<?php

namespace Tests\Feature\Web;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebBlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_displays_published_posts_and_supports_filtering(): void
    {
        $category = Category::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $otherCategory = Category::factory()->create(['name' => 'General', 'slug' => 'general']);

        $published = Post::factory()->published()->for($category)->create(['title' => 'Eloquent Tips']);
        $other = Post::factory()->published()->for($otherCategory)->create(['title' => 'Campus Event']);
        $draft = Post::factory()->draft()->for($category)->create(['title' => 'Secret Draft']);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee($published->title)
            ->assertSee($other->title)
            ->assertDontSee($draft->title);

        $this->get('/?category=laravel&search=Eloquent')
            ->assertStatus(200)
            ->assertSee($published->title)
            ->assertDontSee($other->title);
    }

    public function test_authenticated_user_can_crud_own_post_and_cannot_modify_others(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->create();

        // Guest redirected to login
        $this->get('/posts/create')->assertRedirect('/login');

        // Create post via web UI
        $response = $this->actingAs($owner)->post('/posts', [
            'category_id' => $category->id,
            'title' => 'My First Web Post',
            'body' => 'Full web content body that passes validation rules.',
            'status' => Post::STATUS_PUBLISHED,
            'featured_image' => UploadedFile::fake()->image('cover.png'),
        ]);

        $post = Post::where('title', 'My First Web Post')->firstOrFail();
        $response->assertRedirect(route('posts.show', $post->slug));
        Storage::disk('public')->assertExists($post->featured_image);

        // Another user cannot edit or delete
        $this->actingAs($otherUser)->get(route('posts.edit', $post))->assertStatus(403);
        $this->actingAs($otherUser)->delete(route('posts.destroy', $post))->assertStatus(403);

        // Owner can update & delete
        $this->actingAs($owner)->put(route('posts.update', $post), [
            'category_id' => $category->id,
            'title' => 'Updated Web Post',
            'body' => 'Updated content body with sufficient length.',
            'status' => Post::STATUS_PUBLISHED,
        ])->assertRedirect();

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Updated Web Post']);

        $this->actingAs($owner)->delete(route('posts.destroy', $post))
            ->assertRedirect(route('posts.dashboard'));

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_authenticated_user_can_post_and_delete_own_comment_only(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->published()->create();

        $this->actingAs($owner)->post(route('comments.store', $post), [
            'body' => 'Great tutorial!',
        ])->assertRedirect();

        $comment = Comment::firstOrFail();

        $this->actingAs($otherUser)->delete(route('comments.destroy', $comment))->assertStatus(403);

        $this->actingAs($owner)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
