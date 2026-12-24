@extends('layouts.app', ['title' => __('reset.title')])

@section('content')
    @php($phone = session('recovery.phone'))
    <section class="panel" style="max-width:460px;margin:40px auto;padding:24px">
        <h1 style="font-size:26px">{{ __('reset.title') }}</h1>
        @if ($phone && !request()->has('change'))
            <p class="muted">{{ $phone }} · <a href="?change=1">{{ __('reset.change') }}</a></p>
            <form class="stack" method="post" action="{{ localized_route('password.reset') }}">
                @csrf
                <label>{{ __('reset.otp') }}
                    <input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                </label>
                <label>{{ __('reset.password') }}
                    <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                </label>
                <label>{{ __('reset.confirm') }}
                    <input type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
                </label>
                <button type="submit">{{ __('reset.save') }}</button>
            </form>
            <form method="post" action="{{ localized_route('password.send') }}" style="margin-top:16px">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">
                <button type="submit" class="secondary">{{ __('reset.resend') }}</button>
            </form>
        @else
            <form class="stack" method="post" action="{{ localized_route('password.send') }}">
                @csrf
                <label>{{ __('reset.phone') }}
                    <input type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required autofocus>
                </label>
                <button type="submit">{{ __('reset.send') }}</button>
            </form>
        @endif
        <p><a href="{{ localized_route('login') }}">{{ __('reset.login') }}</a></p>
    </section>
@endsection
