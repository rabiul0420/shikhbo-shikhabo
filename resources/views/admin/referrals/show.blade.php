@extends('admin.referrals.layout')
@section('referral-content')
<section class="panel stack">
    <a href="{{ route('admin.referrals.index') }}">← Referral Management</a>
    <h1>{{ $student->name }}</h1>
    <p>{{ $student->phone }} · Student #{{ $student->id }}</p>
    <div class="metrics">
        <div>Earned<strong>৳{{ number_format($earned) }}</strong></div>
        <div>Paid<strong>৳{{ number_format($paid) }}</strong></div>
        <div>Outstanding<strong>৳{{ number_format($due) }}</strong></div>
    </div>
    @if($due > 0)
        <form class="stack" method="post" action="{{ route('admin.referrals.payments.store', $student) }}">
            @csrf
            <h2>Record a payment</h2>
            <p class="muted">This records a completed payment. No money will be transferred.</p>
            <div class="grid grid-2">
                <label>Amount (৳)<input required type="number" name="amount_taka" min="1" max="{{ $due }}" value="{{ old('amount_taka', $due) }}"></label>
                <label>Transaction ID or receipt number<input required name="reference" maxlength="100" value="{{ old('reference') }}"></label>
            </div>
            <label><input type="checkbox" required name="confirmed" value="1"> I have paid this amount to {{ $student->name }}.</label>
            <div><button class="button">Record payment</button></div>
        </form>
    @else
        <p class="due">No payment due</p>
    @endif
</section>
<section class="panel stack">
    <h2>Payment history</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Recorded</th><th>Amount</th><th>Reference</th><th>Recorded by</th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
            <tr><td>{{ $payment->created_at }}</td><td>৳{{ number_format($payment->amount_taka) }}</td><td>{{ $payment->reference }}</td><td>{{ $payment->recorded_by }}</td></tr>
        @empty
            <tr><td colspan="4">No payments recorded.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $payments->links('pagination::simple-default') }}
</section>
<section class="panel stack">
    <h2>Invited students ({{ $referrals->total() }})</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Student</th><th>Status</th><th>Earned</th><th>Credited</th></tr></thead>
        <tbody>
        @forelse($referrals as $referral)
            <tr>
                <td>{{ $referral->name ?? 'Unavailable account #'.$referral->id }}<small>{{ $referral->phone }}</small></td>
                <td>{{ $referral->created_at ? 'Successful' : 'Pending' }}</td>
                <td>৳{{ number_format($referral->amount_taka ?? 0) }}</td>
                <td>{{ $referral->created_at ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No referrals yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $referrals->links('pagination::simple-default') }}
</section>
@endsection
