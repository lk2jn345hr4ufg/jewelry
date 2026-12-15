@extends('layouts.app')

@section('title', ($activeCategory ? $activeCategory.' — Blog' : 'Jewelry Blog — Guides, Care & Buying Advice') . ' — Gleamion.com')
@section('meta_description', $activeCategory
    ? 'Articles on '.strtolower($activeCategory).' from the Gleamion.com jewelry blog.'
    : 'Practical jewelry advice: buying guides, gemstone explainers, care tips and trends from Gleamion.com.')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-10">

    @if($activeCategory)
        @include('partials.breadcrumbs', ['crumbs' => [
            ['label' => 'Blog', 'url' => route('blog.index')],
            ['label' => $activeCategory],
        ]])
    @endif

    <p class="eyebrow mb-2 {{ $activeCategory ? 'mt-6' : '' }}">Journal</p>
    <h1 class="font-display text-4xl font-semibold">{{ $activeCategory ?: 'The Gleamion Journal' }}</h1>
    <div class="rule-gold mt-3 mb-4" style="max-width:12rem"></div>
    <p class="text-[color:var(--stone)] max-w-2xl">
        {{ $activeCategory
            ? 'Everything we have written on '.strtolower($activeCategory).'.'
            : 'Buying guides, gemstone explainers and care advice — written to be useful rather than to sell you something.' }}
    </p>

    {{-- Search + categories --}}
    <div class="mt-8 flex flex-col lg:flex-row lg:items-center gap-4 justify-between">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('blog.index') }}"
               @class(['chip', '!border-gold !bg-velvet !text-white' => ! $activeCategory])>All</a>
            @foreach($categories as $category)
                <a href="{{ route('blog.category', Str::slug($category)) }}"
                   @class(['chip', '!border-gold !bg-velvet !text-white' => $activeCategory === $category])>{{ $category }}</a>
            @endforeach
        </div>
        <form method="get" action="{{ route('blog.index') }}" class="flex gap-2 lg:max-w-xs w-full">
            <input class="field" type="search" name="q" value="{{ request('q') }}" placeholder="Search articles…">
            <button class="btn btn-outline text-sm">Search</button>
        </form>
    </div>

    {{-- Featured post --}}
    @if($featured)
        <a href="{{ route('blog.show', $featured) }}" class="card mt-8 grid md:grid-cols-2 overflow-hidden group">
            @if($featured->cover_image)
                <img src="{{ $featured->cover_image }}" alt="{{ $featured->cover_alt ?: $featured->title }}"
                     class="w-full h-full object-cover" style="min-height:220px" loading="lazy">
            @else
                <div class="hidden md:block" style="background:linear-gradient(135deg,var(--ink),#2f3a33);min-height:220px"></div>
            @endif
            <div class="p-6 flex flex-col justify-center">
                <p class="eyebrow mb-2">{{ $featured->category ?: 'Latest' }}</p>
                <h2 class="font-display text-3xl font-semibold group-hover:text-[color:var(--gold)]">{{ $featured->title }}</h2>
                <p class="text-sm text-[color:var(--stone)] mt-3">{{ $featured->summary(220) }}</p>
                <p class="text-xs text-[color:var(--stone)] mt-4">
                    {{ $featured->displayDate() }} · {{ $featured->readingTime() }} min read
                </p>
            </div>
        </a>
    @endif

    {{-- Post grid --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 mt-8">
        @forelse($posts as $post)
            @if(! $featured || $post->id !== $featured->id)
                <a href="{{ route('blog.show', $post) }}" class="card flex flex-col overflow-hidden group">
                    @if($post->cover_image)
                        <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}"
                             class="w-full object-cover" style="height:170px" loading="lazy">
                    @endif
                    <div class="p-5 flex flex-col flex-1">
                        @if($post->category)
                            <p class="eyebrow mb-2">{{ $post->category }}</p>
                        @endif
                        <h2 class="font-display text-xl font-semibold group-hover:text-[color:var(--gold)]">{{ $post->title }}</h2>
                        <p class="text-sm text-[color:var(--stone)] mt-2 flex-1">{{ $post->summary(130) }}</p>
                        <p class="text-xs text-[color:var(--stone)] mt-4">
                            {{ $post->displayDate() }} · {{ $post->readingTime() }} min read
                        </p>
                    </div>
                </a>
            @endif
        @empty
            <p class="text-[color:var(--stone)] sm:col-span-2 lg:col-span-3">
                {{ request('q') ? 'No articles match that search.' : 'No articles published yet — check back soon.' }}
            </p>
        @endforelse
    </div>

    <div class="mt-10">{{ $posts->links() }}</div>
</div>
@endsection
