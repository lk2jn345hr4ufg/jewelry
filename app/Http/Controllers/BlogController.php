<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = Post::live()->latest('published_at');

        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)
                ->orWhere('excerpt', 'like', $term)
                ->orWhere('body', 'like', $term));
        }

        return view('blog.index', [
            'posts' => $query->paginate(9)->withQueryString(),
            'categories' => $this->categories(),
            'activeCategory' => null,
            'featured' => $request->filled('q') || $request->get('page') > 1
                ? null
                : Post::live()->latest('published_at')->first(),
        ]);
    }

    public function category(string $slug)
    {
        $name = $this->categories()->first(fn ($c) => Str::slug($c) === $slug);

        abort_unless($name, 404);

        return view('blog.index', [
            'posts' => Post::live()->inCategory($name)->latest('published_at')->paginate(9),
            'categories' => $this->categories(),
            'activeCategory' => $name,
            'featured' => null,
        ]);
    }

    public function show(string $slug)
    {
        $post = Post::live()->where('slug', $slug)->firstOrFail();

        // Cheap view counter: no model events, no updated_at bump.
        Post::whereKey($post->id)->increment('views');

        $related = Post::live()
            ->where('id', '!=', $post->id)
            ->when($post->category, fn ($q) => $q->where('category', $post->category))
            ->latest('published_at')
            ->take(3)
            ->get();

        // Top up with any recent posts when the category is thin.
        if ($related->count() < 3) {
            $related = $related->merge(
                Post::live()
                    ->where('id', '!=', $post->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->latest('published_at')
                    ->take(3 - $related->count())
                    ->get()
            );
        }

        return view('blog.show', [
            'post' => $post,
            'related' => $related,
            'categories' => $this->categories(),
        ]);
    }

    /** Distinct category names that actually have live posts. */
    protected function categories()
    {
        return Post::live()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }
}
