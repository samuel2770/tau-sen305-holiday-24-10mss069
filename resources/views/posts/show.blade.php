@extends('layouts.app')

@section('title', $post->title . ' — ' . config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-3">
            <a href="{{ route('posts.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Back to all posts
            </a>
        </div>

        <article class="card border-0 shadow-sm mb-4">
            @if ($post->featuredImageUrl())
                <img src="{{ $post->featuredImageUrl() }}" class="card-img-top post-hero-img" alt="{{ $post->title }}">
            @endif

            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('posts.index', ['category' => $post->category->slug]) }}" class="badge text-bg-primary text-decoration-none">
                            {{ $post->category->name }}
                        </a>
                        @if ($post->status === \App\Models\Post::STATUS_DRAFT)
                            <span class="badge text-bg-warning">Draft Preview</span>
                        @endif
                    </div>

                    @canany(['update', 'delete'], $post)
                        <div class="d-flex gap-2">
                            @can('update', $post)
                                <a href="{{ route('posts.edit', $post) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                            @endcan
                            @can('delete', $post)
                                <form method="POST" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('Delete this post permanently?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </form>
                            @endcan
                        </div>
                    @endcanany
                </div>

                <h1 class="fw-bold mb-3">{{ $post->title }}</h1>

                <div class="text-muted small mb-4 pb-3 border-bottom d-flex flex-wrap gap-3">
                    <span><i class="bi bi-person-fill me-1"></i>{{ $post->user->name }}</span>
                    <span>
                        <i class="bi bi-calendar3 me-1"></i>
                        {{ optional($post->published_at)->format('F j, Y') ?? $post->created_at->format('F j, Y') }}
                    </span>
                    <span><i class="bi bi-chat-dots me-1"></i>{{ $post->comments->count() }} {{ \Illuminate\Support\Str::plural('comment', $post->comments->count()) }}</span>
                </div>

                <div class="fs-6 lh-lg">
                    {!! nl2br(e($post->body)) !!}
                </div>
            </div>
        </article>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">Comments ({{ $post->comments->count() }})</h2>

                @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
                    @auth
                        <form method="POST" action="{{ route('comments.store', $post) }}" class="mb-4">
                            @csrf
                            <div class="mb-3">
                                <label for="body" class="form-label small fw-semibold">Leave a Comment</label>
                                <textarea
                                    id="body"
                                    name="body"
                                    rows="3"
                                    class="form-control @error('body') is-invalid @enderror"
                                    placeholder="Share your thoughts..."
                                    required
                                >{{ old('body') }}</textarea>
                                @error('body')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-send me-1"></i>Post Comment
                            </button>
                        </form>
                    @else
                        <div class="alert alert-light border mb-4">
                            <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create an account</a> to leave a comment.
                        </div>
                    @endauth
                @else
                    <div class="alert alert-warning small">
                        Publish this post to enable public comments.
                    </div>
                @endif

                @forelse ($post->comments as $comment)
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong class="small">{{ $comment->user->name }}</strong>
                                <span class="text-muted small ms-2">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>

                            @can('delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}" onsubmit="return confirm('Delete this comment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            @endcan
                        </div>
                        <p class="mb-0 small">{!! nl2br(e($comment->body)) !!}</p>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No comments yet. Be the first to comment!</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
