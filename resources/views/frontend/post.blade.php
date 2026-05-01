@extends('frontend.layout')

@section('content')
    <article class="card">
        <span class="chip">{{ $post->category->name ?? 'بدون قسم' }}</span>
        <h1>{{ $post->title }}</h1>

        @if($post->featured_image_url)
            <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}" style="width:100%; max-height:380px; object-fit:cover;">
        @endif

        <div class="content" style="margin-top:1rem;">
            {!! $post->content !!}
        </div>
    </article>

    <section class="card">
        <h3 style="margin-top:0;">ملفات المقال</h3>
        @forelse($post->files as $file)
            <p>
                <span class="chip">{{ strtoupper($file->file_type) }}</span>
                <a href="{{ $file->file_url }}" target="_blank" rel="noopener">فتح الملف</a>
            </p>
        @empty
            <p class="muted">لا توجد ملفات مرفقة.</p>
        @endforelse
    </section>

    <section class="card">
        <h3 style="margin-top:0;">اسئلة MCQs</h3>

        @forelse($post->questions as $index => $question)
            <div class="card" style="border:1px solid #e5e7eb;">
                <p><strong>سوال {{ $index + 1 }}:</strong> {{ $question->question }}</p>

                <div class="mcq-options" data-correct="{{ $question->correct_option }}">
                    @foreach(($question->options ?? []) as $optionIndex => $option)
                        <label style="display:block; margin:.35rem 0; padding:.45rem; border-radius:8px; border:1px solid #e5e7eb;">
                            <input type="radio" name="q{{ $question->id }}" value="{{ $optionIndex }}">
                            {{ $optionIndex + 1 }}) {{ $option['text'] ?? '' }}
                        </label>
                    @endforeach
                </div>

                <button type="button" class="btn check-answer-btn" style="margin-top:.6rem;">Check Answer</button>
            </div>
        @empty
            <p class="muted">اس post ke liye abhi koi MCQ available nahi hai.</p>
        @endforelse
    </section>

    <script>
        document.querySelectorAll('.check-answer-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const container = button.previousElementSibling;
                const correct = container.dataset.correct;
                const labels = container.querySelectorAll('label');
                const selected = container.querySelector('input[type="radio"]:checked');

                labels.forEach((label) => {
                    label.style.backgroundColor = '';
                    label.style.borderColor = '#e5e7eb';
                    label.style.color = '';
                });

                labels.forEach((label) => {
                    const radio = label.querySelector('input[type="radio"]');
                    if (radio.value === correct) {
                        label.style.backgroundColor = '#dcfce7';
                        label.style.borderColor = '#16a34a';
                        label.style.color = '#166534';
                    } else if (selected && radio.checked) {
                        label.style.backgroundColor = '#fee2e2';
                        label.style.borderColor = '#dc2626';
                        label.style.color = '#991b1b';
                    }
                });
            });
        });
    </script>
@endsection
