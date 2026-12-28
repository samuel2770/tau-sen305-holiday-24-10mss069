<div class="mb-3">
    <label for="title" class="form-label fw-semibold">Title</label>
    <input
        type="text"
        id="title"
        name="title"
        value="{{ old('title', $post->title ?? '') }}"
        class="form-control @error('title') is-invalid @enderror"
        required
    >
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="category_id" class="form-label fw-semibold">Category</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Select a category...</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $post->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="status" class="form-label fw-semibold">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="published" @selected(old('status', $post->status ?? 'published') === 'published')>Published</option>
            <option value="draft" @selected(old('status', $post->status ?? '') === 'draft')>Draft</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label for="featured_image" class="form-label fw-semibold">Featured Image <span class="text-muted fw-normal small">(optional, max 2 MB: JPG, PNG, WebP)</span></label>
    <input
        type="file"
        id="featured_image"
        name="featured_image"
        accept="image/jpeg,image/png,image/webp"
        class="form-control @error('featured_image') is-invalid @enderror"
    >
    @error('featured_image')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror

    @if (isset($post) && $post->featuredImageUrl())
        <div class="mt-2 d-flex align-items-center gap-3">
            <img src="{{ $post->featuredImageUrl() }}" alt="Current featured image" class="rounded border" style="height: 70px; width: 110px; object-fit: cover;">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                <label class="form-check-label small text-danger" for="remove_image">Remove current image</label>
            </div>
        </div>
    @endif
</div>

<div class="mb-4">
    <label for="body" class="form-label fw-semibold">Post Content</label>
    <textarea
        id="body"
        name="body"
        rows="9"
        class="form-control @error('body') is-invalid @enderror"
        required
    >{{ old('body', $post->body ?? '') }}</textarea>
    @error('body')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
