<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $primaryAuthor = User::factory()->create([
            'name' => 'Samuel Demo',
            'email' => 'author@example.com',
            'password' => Hash::make('password'),
        ]);

        $secondAuthor = User::factory()->create([
            'name' => 'Jane Developer',
            'email' => 'jane@example.com',
            'password' => Hash::make('password'),
        ]);

        $otherUsers = User::factory(3)->create();
        $allUsers = collect([$primaryAuthor, $secondAuthor])->merge($otherUsers);

        $categoryNames = [
            'Laravel & PHP',
            'Web Security',
            'RESTful APIs',
            'Tutorials',
            'Campus Tech',
        ];

        $categories = collect($categoryNames)->map(function (string $name) {
            return Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
            ]);
        });

        $samplePosts = [
            [
                'title' => 'Getting Started with Laravel Routing and Controllers',
                'category' => 'Laravel & PHP',
                'body' => "Transitioning from Vanilla PHP to Laravel brings structure and clarity to web applications.\n\nInstead of manually parsing request URIs and including view files, Laravel provides expressive route definitions in routes/web.php and routes/api.php mapped cleanly to dedicated controller methods.\n\nCombined with dependency injection and Form Requests, your controllers stay concise, readable, and easy to test.",
            ],
            [
                'title' => 'Securing REST APIs with JWT Authentication',
                'category' => 'Web Security',
                'body' => "Stateless RESTful APIs rely on signed tokens rather than server-side PHP sessions.\n\nUsing php-open-source-saver/jwt-auth, clients authenticate once with /api/v1/auth/login and receive a Bearer token containing the user's subject identifier and expiration timestamp.\n\nOn subsequent requests, the auth:api middleware validates the signature and resolves the authenticated user without storing session state.",
            ],
            [
                'title' => 'Mastering Eloquent Relationships in Multi-User Apps',
                'category' => 'Laravel & PHP',
                'body' => "Eloquent ORM turns relational database tables into expressive PHP objects.\n\nIn a multi-user blog platform, a User hasMany Posts and Comments, a Category hasMany Posts, and each Post belongsTo both a User and a Category while having many Comments.\n\nUsing eager loading with with(['user', 'category']) prevents N+1 query bottlenecks on paginated feeds.",
            ],
            [
                'title' => 'Designing Clean API Resources and HTTP Status Codes',
                'category' => 'RESTful APIs',
                'body' => "Returning raw Eloquent models directly from API endpoints can accidentally expose internal columns or inconsistent shapes.\n\nLaravel's JsonResource classes act as a dedicated transformation layer so every endpoint returns predictable JSON payloads.\n\nPairing resources with accurate HTTP status codes—201 Created, 401 Unauthorized, 403 Forbidden, 404 Not Found, and 422 Unprocessable Entity—makes client integration straightforward.",
            ],
            [
                'title' => 'Enforcing Resource Ownership with Laravel Policies',
                'category' => 'Web Security',
                'body' => "Authentication answers who the user is, while authorization answers what they are allowed to modify.\n\nA PostPolicy and CommentPolicy guarantee that only the original author can update or delete their own content—returning 403 Forbidden whenever another user attempts to tamper with it, whether via the Blade web UI or the REST API.",
            ],
            [
                'title' => 'Handling File Uploads Safely with Laravel Storage',
                'category' => 'Tutorials',
                'body' => "Uploading featured images safely requires validating MIME types and file sizes, generating unique randomized filenames, and storing files outside direct executable directories.\n\nLaravel's public storage disk paired with php artisan storage:link serves uploaded images cleanly while keeping deletion and replacement easy when posts are updated.",
            ],
        ];

        $publishedPosts = collect();

        foreach ($samplePosts as $index => $item) {
            $category = $categories->firstWhere('name', $item['category']);
            $author = $index % 2 === 0 ? $primaryAuthor : $secondAuthor;

            $publishedPosts->push(Post::create([
                'user_id' => $author->id,
                'category_id' => $category->id,
                'title' => $item['title'],
                'slug' => Post::generateUniqueSlug($item['title']),
                'body' => $item['body'],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => now()->subDays(10 - $index),
            ]));
        }

        for ($i = 0; $i < 6; $i++) {
            $publishedPosts->push(
                Post::factory()
                    ->published()
                    ->for($allUsers->random())
                    ->for($categories->random())
                    ->create()
            );
        }

        Post::factory()
            ->draft()
            ->for($primaryAuthor)
            ->for($categories->first())
            ->create([
                'title' => 'Upcoming Draft: Deploying Laravel with Laragon and MySQL',
                'slug' => Post::generateUniqueSlug('Upcoming Draft: Deploying Laravel with Laragon and MySQL'),
            ]);

        Post::factory()
            ->draft()
            ->for($secondAuthor)
            ->for($categories->last())
            ->create();

        foreach ($publishedPosts as $post) {
            Comment::factory(rand(2, 4))->create([
                'post_id' => $post->id,
                'user_id' => fn () => $allUsers->random()->id,
            ]);
        }
    }
}
