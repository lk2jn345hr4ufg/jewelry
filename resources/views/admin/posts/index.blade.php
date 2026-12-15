@extends('layouts.admin')

@section('title', 'Blog posts')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="font-display text-3xl font-semibold text-velvet">Blog posts</h1>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-gold text-sm">New post</a>
    </div>

    <form method="get" class="mb-4 flex flex-wrap gap-2 items-center">
        <input class="field max-w-xs" type="search" name="q" value="{{ request('q') }}" placeholder="Search by title…">
        <input type="hidden" name="status" value="{{ $status }}">
        <button class="btn btn-outline text-sm">Search</button>
    </form>

    <div class="flex flex-wrap gap-2 mb-4">
        @foreach(['all' => 'All', 'published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'] as $key => $label)
            <a href="{{ route('admin.posts.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
               @class(['chip', '!border-gold !bg-velvet !text-white' => $status === $key])>
                {{ $label }} <span @class(['text-ink/40', '!text-goldlight' => $status === $key])>{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-porcelain text-left text-xs uppercase tracking-widest text-gold">
                <tr>
                    <th class="p-3">Title</th>
                    <th class="p-3">Category</th>
                    <th class="p-3">Date</th>
                    <th class="p-3">Views</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                    <tr class="border-t border-line">
                        <td class="p-3">
                            <span class="font-bold">{{ $post->title }}</span>
                            @if($post->is_published)
                                <a href="{{ route('blog.show', $post) }}" target="_blank" rel="noopener"
                                   class="ml-1 text-ink/40 font-normal hover:text-gold" title="View on site">↗</a>
                            @endif
                            <br><span class="text-ink/40 text-xs">/blog/{{ $post->slug }}</span>
                        </td>
                        <td class="p-3">{{ $post->category ?: '—' }}</td>
                        <td class="p-3 whitespace-nowrap">{{ optional($post->published_at ?: $post->created_at)->format('d M Y') }}</td>
                        <td class="p-3">{{ $post->views }}</td>
                        <td class="p-3">
                            <form method="post" action="{{ route('admin.posts.toggle', $post) }}" class="inline">
                                @csrf @method('PATCH')
                                @if($post->is_published && $post->published_at && $post->published_at->isFuture())
                                    <button class="text-xs font-bold text-amber-700 border border-amber-200 px-2 py-0.5 hover:border-gold" title="Scheduled — click to unpublish">◷ Scheduled</button>
                                @elseif($post->is_published)
                                    <button class="text-xs font-bold text-velvet border border-line bg-porcelain px-2 py-0.5 hover:border-gold" title="Click to unpublish">● Live</button>
                                @else
                                    <button class="text-xs font-bold text-ink/50 border border-line px-2 py-0.5 hover:border-gold" title="Click to publish">○ Draft</button>
                                @endif
                            </form>
                        </td>
                        <td class="p-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.posts.edit', $post) }}" class="text-velvet font-bold hover:text-gold">Edit</a>
                            <form action="{{ route('admin.posts.destroy', $post) }}" method="post" class="inline ml-3"
                                  onsubmit="return confirm('Delete this post permanently?')">
                                @csrf @method('DELETE')
                                <button class="text-red-700 font-bold hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-ink/60">No posts yet — write your first one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
