@extends('layouts.admin')

@section('title', $post->exists ? 'Edit post' : 'New post')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="font-display text-3xl font-semibold text-velvet">
            {{ $post->exists ? 'Edit post' : 'New post' }}
        </h1>
        @if($post->exists && $post->is_published)
            <a href="{{ route('blog.show', $post) }}" target="_blank" rel="noopener" class="btn btn-outline text-sm">View on site ↗</a>
        @endif
    </div>

    @if($errors->any())
        <div class="border border-red-300 bg-red-50 text-red-800 text-sm px-4 py-3 mb-6">
            Please fix the errors below.
        </div>
    @endif

    <form method="post"
          action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
          class="grid gap-6 lg:grid-cols-[1fr_300px]">
        @csrf
        @if($post->exists) @method('PUT') @endif

        {{-- Main column --}}
        <div class="space-y-5">
            <div class="card p-6 space-y-5">
                <div>
                    <label class="form-label" for="title">Title</label>
                    <input class="field" id="title" name="title" value="{{ old('title', $post->title) }}" required>
                    @error('title')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label" for="slug">URL slug <span class="font-normal text-ink/50">(leave blank to generate from the title)</span></label>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-ink/50 whitespace-nowrap">/blog/</span>
                        <input class="field font-mono text-sm" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="auto-generated">
                    </div>
                    @error('slug')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                    @if($post->exists)
                        <p class="text-xs text-ink/50 mt-1">Changing this breaks existing links — add a redirect if the post is already indexed.</p>
                    @endif
                </div>

                <div>
                    <label class="form-label" for="excerpt">Excerpt <span class="font-normal text-ink/50">(intro paragraph and listing summary)</span></label>
                    <textarea class="field" id="excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea>
                    @error('excerpt')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label" for="body">Article</label>
                    <div id="bodyEditor" class="bg-white border border-line" style="min-height:26rem"></div>
                    <textarea name="body" id="body" class="hidden">{{ old('body', $post->body) }}</textarea>
                    @error('body')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-ink/50 mt-2">
                        Headings, lists, quotes, links, tables and images are kept. Scripts and styles are stripped on save.
                    </p>
                </div>
            </div>

            <div class="card p-6 space-y-5">
                <h2 class="eyebrow"><span class="facet"></span> Search appearance</h2>
                <div>
                    <label class="form-label" for="meta_title">Meta title <span class="font-normal text-ink/50">(defaults to the post title)</span></label>
                    <input class="field" id="meta_title" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" maxlength="200">
                </div>
                <div>
                    <label class="form-label" for="meta_description">Meta description <span class="font-normal text-ink/50">(aim for 150–160 characters)</span></label>
                    <textarea class="field" id="meta_description" name="meta_description" rows="2" maxlength="300">{{ old('meta_description', $post->meta_description) }}</textarea>
                    <p class="text-xs text-ink/50 mt-1"><span id="metaCount">0</span> characters</p>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-5">
            <div class="card p-5 space-y-4">
                <h2 class="eyebrow"><span class="facet"></span> Publishing</h2>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))>
                    <span class="font-bold">Published</span>
                </label>
                <div>
                    <label class="form-label" for="published_at">Publish date</label>
                    <input class="field" id="published_at" name="published_at" type="datetime-local"
                           value="{{ old('published_at', optional($post->published_at)->format('Y-m-d\TH:i')) }}">
                    <p class="text-xs text-ink/50 mt-1">A future date with "Published" ticked schedules the post — it stays hidden until then.</p>
                    @error('published_at')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-3 pt-2">
                    <button class="btn btn-velvet">{{ $post->exists ? 'Save' : 'Create post' }}</button>
                    <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Cancel</a>
                </div>
            </div>

            <div class="card p-5 space-y-4">
                <h2 class="eyebrow"><span class="facet"></span> Details</h2>
                <div>
                    <label class="form-label" for="category">Category</label>
                    <input class="field" id="category" name="category" list="categoryOptions" value="{{ old('category', $post->category) }}" maxlength="80">
                    <datalist id="categoryOptions">
                        @foreach($categories as $category)
                            <option value="{{ $category }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="form-label" for="author">Author</label>
                    <input class="field" id="author" name="author" value="{{ old('author', $post->author) }}" maxlength="80">
                </div>
            </div>

            <div class="card p-5 space-y-4">
                <h2 class="eyebrow"><span class="facet"></span> Cover image</h2>
                <div>
                    <label class="form-label" for="cover_image">Image URL</label>
                    <input class="field text-sm" id="cover_image" name="cover_image" value="{{ old('cover_image', $post->cover_image) }}" placeholder="https://…">
                    @error('cover_image')<p class="text-red-700 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="cover_alt">Alt text</label>
                    <input class="field" id="cover_alt" name="cover_alt" value="{{ old('cover_alt', $post->cover_alt) }}" maxlength="200">
                </div>
                <div id="coverPreview"></div>
            </div>
        </div>
    </form>
@endsection

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(function () {
    const textarea = document.getElementById('body');
    const quill = new Quill('#bodyEditor', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ header: [2, 3, 4, false] }],
                ['bold', 'italic', 'underline'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['blockquote', 'link', 'image'],
                ['clean']
            ]
        }
    });

    if (textarea.value.trim() !== '') {
        quill.clipboard.dangerouslyPasteHTML(textarea.value);
    }

    textarea.closest('form').addEventListener('submit', function () {
        textarea.value = (quill.getText().trim() === '') ? '' : quill.root.innerHTML;
    });

    // Meta description counter
    const meta = document.getElementById('meta_description');
    const count = document.getElementById('metaCount');
    function sync() {
        count.textContent = meta.value.length;
        count.style.color = (meta.value.length > 160) ? '#b45309' : '';
    }
    meta.addEventListener('input', sync);
    sync();

    // Cover preview
    const cover = document.getElementById('cover_image');
    const preview = document.getElementById('coverPreview');
    function showCover() {
        const v = cover.value.trim();
        preview.innerHTML = v
            ? '<img src="' + v.replace(/"/g, '&quot;') + '" alt="" style="width:100%;border:1px solid var(--line)" onerror="this.style.display=\'none\'">'
            : '';
    }
    cover.addEventListener('change', showCover);
    showCover();
})();
</script>
@endpush
