<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    /**
     * List paginated published posts, with optional ?category=<slug> and ?search=<term>.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->withCount('comments')
            ->filter($request->only(['category', 'search']))
            ->latest('published_at')
            ->paginate($perPage)
            ->withQueryString();

        return PostResource::collection($posts);
    }

    /**
     * Show a single post by ID with its comments.
     */
    public function show(Post $post): PostResource
    {
        Gate::forUser(Auth::guard('api')->user())->authorize('view', $post);

        $post->load(['user', 'category', 'comments.user']);

        return new PostResource($post);
    }

    /**
     * Create a new blog post for the authenticated JWT user.
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->postService->create(
            $request->user('api'),
            $request->validated(),
            $request->file('featured_image')
        );

        $post->load(['user', 'category']);

        return (new PostResource($post))
            ->additional(['message' => 'Post created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an existing post owned by the authenticated JWT user.
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        Gate::forUser($request->user('api'))->authorize('update', $post);

        $updatedPost = $this->postService->update(
            $post,
            $request->validated(),
            $request->file('featured_image'),
            $request->boolean('remove_image')
        );

        return (new PostResource($updatedPost))
            ->additional(['message' => 'Post updated successfully.'])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Delete an existing post owned by the authenticated JWT user.
     */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        Gate::forUser($request->user('api'))->authorize('delete', $post);

        $this->postService->delete($post);

        return response()->json([
            'message' => 'Post deleted successfully.',
        ], 200);
    }
}
