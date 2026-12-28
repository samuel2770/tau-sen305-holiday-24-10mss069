<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    /**
     * Public paginated home page showing published posts with category filter and search.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['category', 'search']);

        $posts = Post::query()
            ->published()
            ->with(['user', 'category'])
            ->withCount('comments')
            ->filter($filters)
            ->latest('published_at')
            ->paginate(6)
            ->withQueryString();

        $categories = Category::query()
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();

        return view('posts.index', [
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => $filters['category'] ?? null,
            'searchTerm' => $filters['search'] ?? '',
        ]);
    }

    /**
     * Authenticated user's post management dashboard (drafts + published).
     */
    public function dashboard(Request $request): View
    {
        $posts = $request->user()
            ->posts()
            ->with('category')
            ->withCount('comments')
            ->latest()
            ->paginate(10);

        return view('posts.dashboard', [
            'posts' => $posts,
        ]);
    }

    /**
     * Show single post view with comments.
     */
    public function show(Post $post): View
    {
        Gate::authorize('view', $post);

        $post->load(['user', 'category', 'comments.user']);

        return view('posts.show', [
            'post' => $post,
        ]);
    }

    /**
     * Show form to create a new post.
     */
    public function create(): View
    {
        return view('posts.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * Persist a newly created post.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $post = $this->postService->create(
            $request->user(),
            $request->validated(),
            $request->file('featured_image')
        );

        return redirect()
            ->route('posts.show', $post->slug)
            ->with('success', 'Post created successfully!');
    }

    /**
     * Show form to edit an existing post owned by the authenticated user.
     */
    public function edit(Post $post): View
    {
        Gate::authorize('update', $post);

        return view('posts.edit', [
            'post' => $post,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * Update an existing post owned by the authenticated user.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $updatedPost = $this->postService->update(
            $post,
            $request->validated(),
            $request->file('featured_image'),
            $request->boolean('remove_image')
        );

        return redirect()
            ->route('posts.show', $updatedPost->slug)
            ->with('success', 'Post updated successfully!');
    }

    /**
     * Delete an existing post owned by the authenticated user.
     */
    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $this->postService->delete($post);

        return redirect()
            ->route('posts.dashboard')
            ->with('success', 'Post deleted successfully!');
    }
}
