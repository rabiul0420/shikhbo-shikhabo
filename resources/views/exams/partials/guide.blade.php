@if ($guide)
    <section class="panel stack" lang="bn">
        <h2>{{ $exam->chapter_names }} অধ্যায়ের প্রস্তুতি</h2>
        <p style="white-space: pre-line">{{ $guide['intro'] }}</p>
        <div class="grid grid-2">
            <div class="panel-soft">
                <h3>গুরুত্বপূর্ণ বিষয়</h3>
                <ul>
                    @foreach (preg_split('/\R/u', $guide['topics']) as $topic)
                        @if (filled($topic))
                            <li>{{ $topic }}</li>
                        @endif
                    @endforeach
                </ul>
                @guest
                    @if ($exam->isRunning())
                        <a class="button" href="{{ route('login', ['redirect_to' => route('exams.show', $exam->slug, false)]) }}">{{ __('site.exam.start_exam') }}</a>
                    @endif
                @endguest
            </div>
            <div class="panel-soft">
                <h3>যেভাবে প্রস্তুতি নেবে</h3>
                <p style="white-space: pre-line">{{ $guide['tips'] }}</p>
                @if ($exam->duration_minutes && $questionCount)
                    @php
                        $bnNumber = static fn ($n) => str_replace(range(0, 9), ['০','১','২','৩','৪','৫','৬','৭','৮','৯'], (string) $n);
                    @endphp
                    <p>সময় ভাগ করে নাও। {{ $bnNumber($exam->duration_minutes) }} মিনিটে {{ $bnNumber($questionCount) }}টি প্রশ্নের জন্য গড়ে প্রায় {{ $bnNumber(max(1, round(60 * $exam->duration_minutes / $questionCount))) }} সেকেন্ড করে পাবে।</p>
                @endif
            </div>
        </div>
        <h2>নমুনা বহুনির্বাচনি প্রশ্ন</h2>
        <p class="muted">আগে নিজে চেষ্টা করো। তারপর উত্তর খুলে ব্যাখ্যা মিলিয়ে নাও।</p>
        @foreach ($guide['samples'] as $sample)
            @if (filled($sample['question'] ?? null))
                <article class="panel-soft stack">
                    <h3>{{ $sample['question'] }}</h3>
                    <ol type="A">
                        @foreach (preg_split('/\R/u', $sample['options']) as $option)
                            <li>{{ $option }}</li>
                        @endforeach
                    </ol>
                    <details>
                        <summary style="cursor:pointer">উত্তর ও ব্যাখ্যা</summary>
                        <strong>{{ $sample['answer'] }}</strong>
                        <p>{{ $sample['explanation'] }}</p>
                    </details>
                </article>
            @endif
        @endforeach
        <h2>সাধারণ জিজ্ঞাসা</h2>
        @foreach ($guide['faq'] as $item)
            @if (filled($item['question'] ?? null))
                <details class="panel-soft">
                    <summary style="cursor:pointer">{{ $item['question'] }}</summary>
                    <p>{{ $item['answer'] }}</p>
                </details>
            @endif
        @endforeach
    </section>
@endif
@if ($related->isNotEmpty())
    <nav class="panel stack">
        <h2>{{ app()->getLocale() === 'bn' ? 'একই বিষয়ের আরও পরীক্ষা' : 'Related exams' }}</h2>
        @foreach ($related as $other)
            <a href="{{ route('exams.show', $other->slug) }}">{{ $other->title }}</a>
        @endforeach
    </nav>
@endif
