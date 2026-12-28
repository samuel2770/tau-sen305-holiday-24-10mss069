@extends('layouts.app')

@section('title', 'Home — ' . config('app.name'))

@section('content')
<div class="p-4 p-md-5 mb-4 rounded-3 bg-dark text-white shadow-sm">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <h1 class="display-6 fw-bold mb-2">Explore Articles &amp; Developer Stories</h1>
            <p class="lead text-light opacity-75 mb-0">
                A multi-user Laravel blog platform with categories, discussions, and a JWT-secured RESTful API.
            </p>
        </div>
        <div class="col-lg-5">
            <form method="GET" action="{{ route('posts.index') }}" class="d-flex gap-2">
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <input
                    type="search"
                    name="search"
                    value="{{ $searchTerm }}"
                    class="form-control"
                    placeholder="Search posts by title or content..."
                    aria-label="Search posts"
                >
                <button class="btn btn-primary px-3" type="submit">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-9">
        @if ($activeCategory || $searchTerm !== '')
            <div class="d-flex flex-wrap align-items-center justify-content-between bg-white border rounded p-3 mb-3">
                <div class="small text-muted">
                    Showing results
                    @if ($activeCategory)
                        in category <span class="badge bg-primary">{{ $activeCategory }}</span>
                    @endif
                    @if ($searchTerm !== '')
                        matching <strong>"{{ $searchTerm }}"</strong>
                    @endif
                </div>
                <a href="{{ route('posts.index') }}" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
            </div>
        @endif

        @if ($posts->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-journal-x display-4 text-muted"></i>
                    <h2 class="h5 mt-3">No published posts found</h2>
                    <p class="text-muted mb-3">Try clearing your filters or write the first article.</p>
                    @auth
                        <a href="{{ route('posts.create') }}" class="btn btn-primary">Write a Post</a>
                    @endauth
                </div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-md-2 g-4">
                @foreach ($posts as $post)
                    <div class="col">
                        <article class="card h-100 border-0 shadow-sm">
                            @if ($post->featuredImageUrl())
                                <img src="{{ $post->featuredImageUrl() }}" class="card-img-top post-card-img" alt="{{ $post->title }}">
                            @endif
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <a href="{{ route('posts.index', ['category' => $post->category->slug]) }}" class="badge text-bg-primary text-decoration-none">
                                        {{ $post->category->name }}
                                    </a>
                                    <span class="small text-muted">
                                        {{ optional($post->published_at)->format('M d, Y') ?? $post->created_at->format('M d, Y') }}
                                    </span>
                                </div>

                                <h2 class="h5 card-title fw-bold">
                                    <a href="{{ route('posts.show', $post->slug) }}" class="text-decoration-none text-dark stretched-link">
                                        {{ $post->title }}
                                    </a>
                                </h2>

                                <p class="card-text text-muted small flex-grow-1">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($post->body), 140) }}
                                </p>
                            </div>
                            <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center small text-muted pb-3">
                                <span><i class="bi bi-person me-1"></i>{{ $post->user->name }}</span>
                                <span><i class="bi bi-chat-dots me-1"></i>{{ $post->comments_count }}</span>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex justify-content-center">
                {{ $posts->links() }}
            </div>
        @endif
    </div>

    <aside class="col-lg-3">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-tags me-1"></i>Categories
            </div>
            <div class="list-group list-group-flush">
                <a
                    href="{{ route('posts.index', array_filter(['search' => $searchTerm])) }}"
                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ !$activeCategory ? 'active' : '' }}"
                >
                    All Categories
                </a>
                @foreach ($categories as $category)
                    <a
                        href="{{ route('posts.index', array_filter(['category' => $category->slug, 'search' => $searchTerm])) }}"
                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $activeCategory === $category->slug ? 'active' : '' }}"
                    >
                        <span>{{ $category->name }}</span>
                        <span class="badge {{ $activeCategory === $category->slug ? 'bg-light text-primary' : 'bg-secondary rounded-pill' }}">
                            {{ $category->posts_count }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        @auth
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h3 class="h6 fw-bold">Author Tools</h3>
                    <p class="small text-muted">Share your latest tutorial or technical notes.</p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('posts.create') }}" class="btn btn-primary btn-sm">Create New Post</a>
                        <a href="{{ route('posts.dashboard') }}" class="btn btn-outline-secondary btn-sm">Manage My Posts</a>
                    </div>
                </div>
            </div>
        @endauth
    </aside>
</div>
@endsection
