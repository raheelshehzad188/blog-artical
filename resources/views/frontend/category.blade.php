@extends('frontend.layout')

@section('content')
    <div class="card">
        <span class="chip">{{ $category->name }}</span>
        <h1>{{ $category->name }}</h1>
        <p>{{ $category->description }}</p>
    </div>

    @if($category->subcategories->isNotEmpty())
        <h2>الأقسام الفرعية</h2>
        <div class="grid">
            @foreach($category->subcategories as $sub)
                <div class="card">
                    <h3>{{ $sub->name }}</h3>
                    <a class="btn" href="{{ route('category.show', $sub->slug) }}">فتح القسم الفرعي</a>
                </div>
            @endforeach
        </div>
    @endif

    <h2>المقالات</h2>
    <div class="grid">
        @forelse($category->posts as $post)
            <div class="card">
                @if($post->featured_image_url)
                    <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}" style="width:100%; height:170px; object-fit:cover; border-radius:10px; margin-bottom:.7rem;">
                @endif
                <h3>{{ $post->title }}</h3>
                <p class="muted">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 110) }}</p>
                <a class="btn" href="{{ route('post.show', $post->slug) }}">قراءة المقال</a>
            </div>
        @empty
            <div class="card">لا توجد مقالات ضمن هذا القسم.</div>
        @endforelse
    </div>
@endsection
