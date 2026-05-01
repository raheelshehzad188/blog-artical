@extends('frontend.layout')

@section('content')
    <div class="card">
        <h1 style="margin-top:0;">أهلاً بك في {{ $siteSettings->site_name ?? 'مدونة عربية' }}</h1>
        <p class="muted">اختر القسم من القائمة العلوية، ثم استعرض المقالات والتفاصيل مع روابط PDF واسئلة MCQs.</p>
    </div>

    <h2>الأقسام الرئيسية</h2>
    <div class="grid">
        @forelse($categories as $category)
            <div class="card">
                <span class="chip">{{ $category->name }}</span>
                <p>{{ $category->description }}</p>
                <a class="btn" href="{{ route('category.show', $category->slug) }}">عرض القسم</a>
            </div>
        @empty
            <div class="card">لا توجد أقسام حالياً.</div>
        @endforelse
    </div>

    <h2>أحدث المقالات</h2>
    <div class="grid">
        @forelse($latestPosts as $post)
            <div class="card">
                <span class="chip">{{ $post->category->name ?? 'بدون قسم' }}</span>
                <h3>{{ $post->title }}</h3>
                <a class="btn" href="{{ route('post.show', $post->slug) }}">قراءة المقال</a>
            </div>
        @empty
            <div class="card">لا توجد مقالات حالياً.</div>
        @endforelse
    </div>
@endsection
