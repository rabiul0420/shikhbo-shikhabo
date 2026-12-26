@extends('layouts.app', ['title' => __('referrals.title')])

@push('styles')
    <style>
        .referral-reward {
            width: min(680px, 100%);
            padding: clamp(18px, 4vw, 30px);
            border: 1px solid #a7f3d0;
            border-radius: 16px;
            background: #ecfdf5;
            color: #064e3b;
        }
        .referral-reward h1 { margin: 0 0 8px; }
        .referral-reward p { margin: 0; }
    </style>
@endpush

@section('content')
    <div class="profile-page">
        <header class="referral-reward">
            <h1>{{ __('referrals.reward_heading') }}</h1>
            <p>{{ __('referrals.description') }}</p>
        </header>

        <section class="panel content-panel profile-card stack">
            <dl class="profile-list">
                <div>
                    <dt>{{ __('referrals.balance') }}</dt>
                    <dd>৳{{ number_format($referralBalance) }}</dd>
                </div>
                <div>
                    <dt>{{ app()->getLocale() === 'bn' ? 'মোট পরিশোধিত' : 'Total paid' }}</dt>
                    <dd>৳{{ number_format($referralPaid) }}</dd>
                </div>
                <div>
                    <dt>{{ __('referrals.count') }}</dt>
                    <dd>{{ $referralCount }}</dd>
                </div>
                <div>
                    <dt>{{ __('referrals.code') }}</dt>
                    <dd><code>{{ $referralCode }}</code></dd>
                </div>
            </dl>
            <label for="referral-link">{{ __('referrals.link') }}</label>
            <input id="referral-link" type="url" value="{{ $referralLink }}" readonly>
            <div class="row">
                <button id="copy-referral-link" type="button">{{ __('referrals.copy') }}</button>
                <span id="referral-copy-status" role="status"></span>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('copy-referral-link').addEventListener('click', async () => {
            const link = document.getElementById('referral-link');
            const status = document.getElementById('referral-copy-status');

            try {
                await navigator.clipboard.writeText(link.value);
                status.textContent = @json(__('referrals.copied'));
            } catch {
                link.focus();
                link.select();
                status.textContent = @json(__('referrals.copy_manually'));
            }
        });
    </script>
@endpush
