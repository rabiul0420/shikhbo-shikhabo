@extends('admin.referrals.layout')
@section('referral-content')
<section class="panel stack">
    <h1>Referral Management</h1>
    <form class="row" method="get" action="{{ route('admin.referrals.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Student name or mobile number" aria-label="Student name or mobile number">
        <button class="button">Search</button>
        <a class="button secondary" href="{{ route('admin.referrals.index') }}">Reset</a>
    </form>
    <p class="muted">{{ $students->total() }} {{ $search === '' ? 'referrers' : 'matching students · totals for this search' }}</p>
    <div class="metrics">
        <div>Successful referrals<strong>{{ number_format($totals->successful ?? 0) }}</strong></div>
        <div>Total earned<strong>৳{{ number_format($totals->earned ?? 0) }}</strong></div>
        <div>Paid<strong>৳{{ number_format($totals->paid ?? 0) }}</strong></div>
        <div>Outstanding<strong>৳{{ number_format($totals->due ?? 0) }}</strong></div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Successful</th><th>Earned</th><th>Paid</th><th>Due</th><th>Account</th></tr></thead>
            <tbody>
            @forelse($students as $row)
                <tr>
                    <td>{{ $row->name }} <small>{{ $row->phone }}</small></td>
                    <td>{{ $row->successful }}</td>
                    <td>৳{{ number_format($row->earned) }}</td>
                    <td>৳{{ number_format($row->paid) }}</td>
                    <td class="due">৳{{ number_format($row->due) }}</td>
                    <td><a class="button secondary" href="{{ route('admin.referrals.show', $row->id) }}">Details</a></td>
                </tr>
            @empty
                <tr><td colspan="6">No referrals match this view.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $students->links('pagination::simple-default') }}
</section>
@endsection
