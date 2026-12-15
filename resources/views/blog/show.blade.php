@extends('layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' — Gleamion.com')
@section('meta_description', $post->meta_description ?: $post->summary(160))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-10">

    @php
        $crumbs = [['label' => 'Blog', 'url' => route('blog.index')]];
        if ($post->category) {
            $crumbs[] = ['label' => $post->category, 'url' => route('blog.category', Str::slug($post->category))];
        }
        $crumbs[] = ['label' => $post->title];
    @endphp
    @include('partials.breadcrumbs', ['crumbs' => $crumbs])

    <article class="mt-6">
        <header>
            @if($post->category)
                <p class="eyebrow mb-2">{{ $post->category }}</p>
            @endif
            <h1 class="font-display text-4xl sm:text-5xl font-semibold leading-tight">{{ $post->title }}</h1>
            <div class="rule-gold mt-4 mb-4" style="max-width:8rem"></div>
            <p class="text-sm text-[color:var(--stone)]">
                {{ $post->displayDate() }} · {{ $post->readingTime() }} min read
                @if($post->author) · by {{ $post->author }} @endif
            </p>
            @if($post->excerpt)
                <p class="text-lg text-[color:var(--stone)] mt-5 leading-relaxed">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if($post->cover_image)
            <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}"
                 class="w-full object-cover mt-8" style="max-height:440px">
        @endif

        <div class="article-body mt-8">
            {!! $post->body !!}
        </div>
    </article>

    {{-- Cross-link into the rest of the site --}}
    <div class="card p-6 mt-12">
        <h2 class="font-display text-2xl font-semibold mb-2">Put this into practice</h2>
        <div class="rule-gold mb-4" style="max-width:6rem"></div>
        <div class="grid gap-3 sm:grid-cols-3">
            <a href="{{ route('tools.index') }}" class="flex items-center gap-3 px-4 py-3 border border-[color:var(--line)] hover:border-[color:var(--champagne)] group">
                <span class="facet-sm" style="background:var(--champagne)"></span>
                <span class="text-sm font-medium group-hover:text-[color:var(--gold)]">Jewelry tools</span>
            </a>
            <a href="{{ route('search') }}" class="flex items-center gap-3 px-4 py-3 border border-[color:var(--line)] hover:border-[color:var(--champagne)] group">
                <span class="facet-sm" style="background:var(--champagne)"></span>
                <span class="text-sm font-medium group-hover:text-[color:var(--gold)]">Find a jeweler</span>
            </a>
            <a href="{{ route('coupons.index') }}" class="flex items-center gap-3 px-4 py-3 border border-[color:var(--line)] hover:border-[color:var(--champagne)] group">
                <span class="facet-sm" style="background:var(--champagne)"></span>
                <span class="text-sm font-medium group-hover:text-[color:var(--gold)]">Current deals</span>
            </a>
        </div>
    </div>

    {{-- Related --}}
    @if($related->isNotEmpty())
        <div class="mt-12">
            <h2 class="font-display text-2xl font-semibold mb-2">Keep reading</h2>
            <div class="rule-gold mb-6" style="max-width:6rem"></div>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach($related as $other)
                    <a href="{{ route('blog.show', $other) }}" class="card p-5 flex flex-col group">
                        @if($other->category)
                            <p class="eyebrow mb-2">{{ $other->category }}</p>
                        @endif
                        <h3 class="font-display text-lg font-semibold group-hover:text-[color:var(--gold)]">{{ $other->title }}</h3>
                        <p class="text-sm text-[color:var(--stone)] mt-2 flex-1">{{ $other->summary(90) }}</p>
                        <p class="text-xs text-[color:var(--stone)] mt-3">{{ $other->readingTime() }} min read</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('head')
<style>
    .article-body { font-size: 1.05rem; line-height: 1.75; color: #2b2f2c; }
    .article-body p { margin: 0 0 1.15rem; }
    .article-body h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.9rem; font-weight: 600; margin: 2.2rem 0 .8rem; }
    .article-body h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.45rem; font-weight: 600; margin: 1.8rem 0 .6rem; }
    .article-body h4 { font-weight: 600; margin: 1.4rem 0 .5rem; }
    .article-body ul, .article-body ol { margin: 0 0 1.15rem 1.4rem; }
    .article-body ul { list-style: disc; }
    .article-body ol { list-style: decimal; }
    .article-body li { margin-bottom: .4rem; }
    .article-body a { color: var(--gold); text-decoration: underline; text-underline-offset: 2px; }
    .article-body blockquote { border-left: 3px solid var(--gold); background: #FBF7EC; padding: 1rem 1.25rem; margin: 1.5rem 0; font-style: italic; }
    .article-body img { max-width: 100%; height: auto; margin: 1.5rem 0; }
    .article-body figcaption { font-size: .85rem; color: var(--stone); text-align: center; margin-top: -1rem; margin-bottom: 1.5rem; }
    .article-body hr { border: 0; border-top: 1px solid var(--line); margin: 2rem 0; }
    .article-body table { width: 100%; border-collapse: collapse; margin: 1.5rem 0; font-size: .95rem; }
    .article-body th, .article-body td { border-bottom: 1px solid var(--line); padding: .6rem .5rem; text-align: left; }
    .article-body th { font-weight: 600; }
    .article-body code { background: #F3EFE4; padding: .1rem .35rem; font-size: .9em; }
    .article-body pre { background: #F3EFE4; padding: 1rem; overflow-x: auto; margin: 1.5rem 0; }
</style>
@endpush

@push('scripts')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $post->title,
    'description' => $post->meta_description ?: $post->summary(160),
    'datePublished' => optional($post->published_at ?: $post->created_at)->toAtomString(),
    'dateModified' => optional($post->updated_at)->toAtomString(),
    'author' => ['@type' => $post->author ? 'Person' : 'Organization', 'name' => $post->author ?: 'Gleamion.com'],
    'publisher' => ['@type' => 'Organization', 'name' => 'Gleamion.com'],
    'mainEntityOfPage' => route('blog.show', $post),
] + ($post->cover_image ? ['image' => $post->cover_image] : []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
