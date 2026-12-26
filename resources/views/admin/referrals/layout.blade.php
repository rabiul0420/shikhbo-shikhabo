@extends('layouts.app', ['title' => 'Referral Management'])
@push('styles')
<style>
.referrals .metrics { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px }
.referrals .metrics div { padding:16px; background:#eef4fa; border-radius:12px; color:#354964 }
.referrals .metrics div:last-child { background:#d8f6eb; color:#065f46 }
.referrals .metrics strong { display:block; font-size:1.45rem; margin-top:6px }
.referrals .row input:not([type=checkbox]) { flex:1; min-width:150px }
.referrals input[type=checkbox] { width:auto }
.referrals table { width:100%; text-align:left; border-collapse:collapse }
.referrals td,.referrals th { padding:12px 10px; border-bottom:1px solid #e1e9ef; white-space:nowrap }
.referrals th { color:#52637a; background:#f6f9fb }
.referrals td small { display:block; color:#52637a }
.referrals .due { color:#08735b; font-weight:700 }
</style>
@endpush
@section('content')
<div class="admin-layout">
    @include('admin.partials.sidebar')
    <div class="admin-content stack referrals">
        @yield('referral-content')
    </div>
</div>
@endsection
