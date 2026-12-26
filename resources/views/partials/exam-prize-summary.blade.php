@if ($hasPrizeOffer)
    <details class="exam-prize-summary">
        <summary>
            <span class="exam-prize-preview">{{ __('site.exam.' . ($exam->first_prize ? 'first_prize' : ($exam->second_prize ? 'second_prize' : 'third_prize'))) }}: {{ $exam->first_prize ?: ($exam->second_prize ?: $exam->third_prize) }}</span>
            <span class="exam-prize-details-label">{{ __('site.exam.prize_details') }}</span>
        </summary>
        <dl class="exam-prize-list">
            @foreach (['first_prize', 'second_prize', 'third_prize'] as $prizeField)
                @if ($exam->{$prizeField})
                    <div><dt>{{ __('site.exam.' . $prizeField) }}</dt><dd>{{ $exam->{$prizeField} }}</dd></div>
                @endif
            @endforeach
        </dl>
    </details>
@endif