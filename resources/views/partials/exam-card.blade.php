@php
    $existingAttempt = auth()->check() && ! auth()->user()->is_admin
        ? $exam->attempts->first()
        : null;
    $statusLabel = __('site.home.status_' . $status);
@endphp
@php
    $hasPrizeOffer = $exam->hasPrizes();
    $prizeOfferEnded = $exam->ends_at && $exam->ends_at->lt(today());
@endphp
<article class="exam-card{{ $hasPrizeOffer ? ' exam-card-with-prizes' : '' }}{{ $hasPrizeOffer && $prizeOfferEnded ? ' exam-card-prizes-ended' : '' }}">
    <div class="exam-card-head">
        @if ($hasPrizeOffer)
            <span class="prize-offer-badge"><span aria-hidden="true">🎁</span> {{ __($prizeOfferEnded ? 'site.exam.prize_offer_ended' : 'site.exam.prize_offer_badge') }}</span>
        @endif
        @if (($showAcademicClass ?? false) && $exam->academicClass)
            <strong class="exam-card-class">{{ $exam->academicClass->name }}</strong>
        @endif
        <span class="eyebrow">{{ $exam->subject->name }}</span>
        <h3><a href="{{ route('exams.show', $exam->slug) }}">{{ $exam->title }}</a></h3>
    </div>

    <div class="exam-meta">
        <div class="exam-meta-item">
            <span>{{ __('site.exam.chapter') }}</span>
            <strong>{{ $exam->chapter_names }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>{{ __('site.exam.questions') }}</span>
            <strong>{{ $exam->questions->count() }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>{{ __('site.exam.starts') }}</span>
            <strong>{{ $exam->starts_at ? $exam->starts_at->format('M d, Y') : __('site.exam.any_time') }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>{{ __('site.exam.deadline') }}</span>
            <strong>{{ $exam->ends_at ? $exam->ends_at->format('M d, Y') : __('site.exam.no_deadline') }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>{{ __('site.exam.duration') }}</span>
            <strong>{{ $exam->duration_minutes ? __('site.exam.minutes', ['count' => $exam->duration_minutes]) : '-' }}</strong>
        </div>
    </div>

    @include('partials.exam-prize-summary')

    <div class="exam-card-actions">
        <span class="pill status-{{ $status }}">{{ $statusLabel }}</span>
        @if ($existingAttempt)
            <span class="pill status-expired">{{ __('site.exam.already_taken') }}</span>
            <a class="button secondary" href="{{ route('exam-attempts.result', $existingAttempt) }}">{{ __('site.exam.view_result') }}</a>
        @elseif (! auth()->check())
            <a class="button secondary" href="{{ route('exams.show', $exam->slug) }}">{{ __('site.exam.view_details') }}</a>
            <a class="button" href="{{ route('login', ['redirect_to' => route('exams.show', $exam->slug, false)]) }}">{{ __('site.exam.login_to_start') }}</a>
        @elseif ($status === 'running')
            <a class="button" href="{{ route('exams.show', $exam->slug) }}">{{ __('site.exam.start_exam') }}</a>
        @elseif ($status === 'upcoming')
            <span class="pill status-upcoming">{{ __('site.exam.not_started') }}</span>
            <a class="button secondary" href="{{ route('exams.show', $exam->slug) }}">{{ __('site.exam.view_details') }}</a>
        @else
            <a class="button" href="{{ route('exams.show', $exam->slug) }}">{{ __('site.exam.view_questions') }}</a>
        @endif
    </div>
</article>
