<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\ArticleHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $posts = Post::query()
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->when($status === 'published', fn ($q) => $q->live())
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($status === 'scheduled', fn ($q) => $q->where('is_published', true)->where('published_at', '>', now()))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'status' => $status,
            'counts' => [
                'all' => Post::count(),
                'published' => Post::live()->count(),
                'draft' => Post::where('is_published', false)->count(),
                'scheduled' => Post::where('is_published', true)->where('published_at', '>', now())->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.posts.form', [
            'post' => new Post(['is_published' => false]),
            'categories' => $this->knownCategories(),
        ]);
    }

    public function store(Request $request)
    {
        $post = Post::create($this->validated($request));

        return redirect()->route('admin.posts.edit', $post)->with('ok', 'Post created.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => $this->knownCategories(),
        ]);
    }

    public function update(Request $request, Post $post)
    {
        $post->update($this->validated($request, $post));

        return redirect()->route('admin.posts.index')->with('ok', 'Post updated.');
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return back()->with('ok', 'Post deleted.');
    }

    /** Quick publish / unpublish from the list. */
    public function toggle(Post $post)
    {
        $post->update([
            'is_published' => ! $post->is_published,
            'published_at' => $post->published_at ?: now(),
        ]);

        return back()->with('ok', $post->is_published
            ? "\"{$post->title}\" is now live."
            : "\"{$post->title}\" is back to draft.");
    }

    protected function validated(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'regex:/^[a-z0-9-]+$/',
                'unique:posts,slug'.($post ? ','.$post->id : '')],
            'category' => ['nullable', 'string', 'max:80'],
            'author' => ['nullable', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:200000'],
            'cover_image' => ['nullable', 'url', 'max:500'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'meta_title' => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'published_at' => ['nullable', 'date'],
        ]);

        $data['body'] = ArticleHtml::clean($data['body'] ?? null);
        $data['is_published'] = $request->boolean('is_published');
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title'], $post?->id);

        // Publishing without a date set means "now".
        if ($data['is_published'] && blank($data['published_at'])) {
            $data['published_at'] = $post?->published_at ?: now();
        }

        return $data;
    }

    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'post';
        $slug = $base;
        $n = 2;

        while (Post::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    protected function knownCategories(): array
    {
        $used = Post::whereNotNull('category')->where('category', '!=', '')
            ->distinct()->orderBy('category')->pluck('category')->all();

        $suggested = ['Buying guides', 'Care & cleaning', 'Gemstones', 'Trends', 'Watches', 'Industry news'];

        return array_values(array_unique(array_merge($used, $suggested)));
    }
}
