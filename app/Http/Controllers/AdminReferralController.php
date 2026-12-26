<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminReferralController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $credits = DB::table('referral_credits')->groupBy('student_id')
            ->selectRaw('student_id, COUNT(*) as successful, SUM(amount_taka) as earned');
        $payments = DB::table('referral_payments')->groupBy('student_id')
            ->selectRaw('student_id, SUM(amount_taka) as paid');
        $accounts = DB::table('students as s')
            ->leftJoinSub($credits, 'c', 'c.student_id', '=', 's.id')
            ->leftJoinSub($payments, 'p', 'p.student_id', '=', 's.id')
            ->selectRaw('s.id, s.name, s.phone, COALESCE(successful,0) as successful, COALESCE(earned,0) as earned, COALESCE(paid,0) as paid, COALESCE(earned,0)-COALESCE(paid,0) as due')
            ->when($search !== '', fn ($q) => $q->where(fn ($query) => $query
                ->where('s.name', 'like', "%$search%")->orWhere('s.phone', 'like', "%$search%")),
                fn ($q) => $q->where(fn ($query) => $query->whereNotNull('c.student_id')
                    ->orWhereExists(fn ($sub) => $sub->from('students as invited')
                        ->whereColumn('invited.referred_by_id', 's.id'))));
        $totals = DB::query()->fromSub($accounts, 'accounts')
            ->selectRaw('SUM(successful) as successful, SUM(earned) as earned, SUM(paid) as paid, SUM(due) as due')->first();
        $students = $accounts->orderByDesc('due')->orderBy('s.id')->paginate(25)->withQueryString();

        return view('admin.referrals.index', compact('students', 'search', 'totals'));
    }

    public function show(Student $student)
    {
        $invited = DB::table('students')->where('referred_by_id', $student->id)
            ->select('id', 'name', 'phone');
        $deleted = DB::table('referral_credits as c')->where('c.student_id', $student->id)
            ->whereNotExists(fn ($q) => $q->from('students')->whereColumn('students.id', 'c.invitee_id')
                ->where('referred_by_id', $student->id))
            ->selectRaw('invitee_id as id, NULL as name, NULL as phone');
        $referrals = DB::query()->fromSub($invited->unionAll($deleted), 'i')
            ->leftJoin('referral_credits as c', fn ($join) => $join->on('i.id', '=', 'c.invitee_id')
                ->where('c.student_id', $student->id))
            ->select('i.*', 'c.created_at', 'c.amount_taka')->orderByDesc('i.id')
            ->paginate(20, ['*'], 'invites')->withQueryString();
        $payments = DB::table('referral_payments')->where('student_id', $student->id)
            ->orderByDesc('id')->paginate(20, ['*'], 'payments')->withQueryString();
        $earned = (int) $student->referralCredits()->sum('amount_taka');
        $paid = $student->referralPaid();
        $due = $earned - $paid;

        return view('admin.referrals.show', compact('student', 'referrals', 'payments', 'earned', 'paid', 'due'));
    }

    public function store(Request $request, Student $student)
    {
        $data = $request->validate([
            'amount_taka' => 'required|integer|min:1|max:4294967295',
            'reference' => 'required|string|max:100',
            'confirmed' => 'accepted',
        ]);
        try {
            DB::transaction(function () use ($student, $data, $request) {
                $account = Student::lockForUpdate()->findOrFail($student->id);
                if ($data['amount_taka'] > $account->referralBalance()) {
                    throw ValidationException::withMessages(['amount_taka' => 'Payment exceeds the outstanding balance.']);
                }
                DB::table('referral_payments')->insert([
                    'student_id' => $account->id,
                    'admin_id' => $request->user()->id,
                    'recorded_by' => $request->user()->name,
                    'amount_taka' => $data['amount_taka'],
                    'reference' => mb_strtoupper(trim($data['reference'])),
                    'created_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['reference' => 'This transaction reference has already been recorded.']);
        }

        return redirect()->route('admin.referrals.show', $student)->with('status', 'Payment recorded.');
    }
}
