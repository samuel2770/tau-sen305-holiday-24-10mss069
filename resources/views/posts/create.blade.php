@extends('layouts.app')

@section('title', 'Create Post — ' . config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-4">Write a New Post</h1>

                <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('posts._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('posts.dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>Save Post
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
