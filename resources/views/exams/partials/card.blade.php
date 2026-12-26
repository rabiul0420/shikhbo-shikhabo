@php
    $hasPrizeOffer = $exam->hasPrizes();
    $prizeOfferEnded = $exam->ends_at && $exam->ends_at->lt(today());
@endphp
<article class="exam-card{{ $hasPrizeOffer ? ' exam-card-with-prizes' : '' }}{{ $hasPrizeOffer && $prizeOfferEnded ? ' exam-card-prizes-ended' : '' }}">
    <div class="exam-card-head">
        @if ($hasPrizeOffer)
            <span class="prize-offer-badge"><span aria-hidden="true">🎁</span> {{ __($prizeOfferEnded ? 'site.exam.prize_offer_ended' : 'site.exam.prize_offer_badge') }}</span>
        @endif
        <span class="eyebrow">{{ $exam->subject->name }}</span>
        <h3><a href="{{ route('exams.show', $exam->slug) }}">{{ $exam->title }}</a></h3>
    </div>

    <div class="exam-meta">
        <div class="exam-meta-item">
            <span>Chapter</span>
            <strong>{{ $exam->chapter_names }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>Questions</span>
            <strong>{{ $exam->questions->count() }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>Starts</span>
            <strong>{{ $exam->starts_at ? $exam->starts_at->format('M d, Y') : 'Any time' }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>Deadline</span>
            <strong>{{ $exam->ends_at ? $exam->ends_at->format('M d, Y') : 'No deadline' }}</strong>
        </div>
        <div class="exam-meta-item">
            <span>Duration</span>
            <strong>{{ $exam->duration_minutes ? $exam->duration_minutes . ' mins' : '-' }}</strong>
        </div>
    </div>

    @include('partials.exam-prize-summary')

    <div class="exam-card-actions">
        <span class="pill status-{{ $status }}">{{ ucfirst($status) }}</span>
        @if ($existingAttempt)
            <span class="pill status-expired">Already participated</span>
            <a class="button secondary" href="{{ route('exam-attempts.result', $existingAttempt) }}">View result</a>
        @elseif (! auth()->check())
            <a class="button secondary" href="{{ route('exams.show', $exam) }}">View details</a>
            <a class="button" href="{{ route('login', ['redirect_to' => route('exams.show', $exam, false)]) }}">Login to start</a>
        @elseif ($status === 'running')
            <a class="button" href="{{ route('exams.show', $exam) }}">Start exam</a>
        @elseif ($status === 'upcoming')
            <span class="pill status-upcoming">Not started</span>
            <a class="button secondary" href="{{ route('exams.show', $exam) }}">View details</a>
        @else
            <a class="button" href="{{ route('exams.show', $exam) }}">View questions</a>
        @endif
    </div>
</article>
