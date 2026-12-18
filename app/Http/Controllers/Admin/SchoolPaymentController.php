<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SchoolPaymentAccount;
use App\Models\SchoolPaymentEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolPaymentController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(permit('admin.schoolPayments.index'), 403);

        $adminId = auth()->guard('admin')->id();
        $schools = Admin::query()->where('id', '!=', 1)
            ->when($adminId != 1, fn ($query) => $query->where('id', $adminId))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%' . trim($request->search) . '%'))
            ->with('role')->orderBy('name')->get();

        $accounts = SchoolPaymentAccount::whereIn('school_id', $schools->pluck('id'))
            ->withSum('entriesForTotals as received_amount', 'amount')->get()->keyBy('school_id');

        $rows = $schools->map(function ($school) use ($accounts) {
            $account = $accounts->get($school->id);
            $received = (float) ($account?->received_amount ?? 0);
            $agreed = (float) ($account?->agreed_amount ?? 0);
            return (object) [
                'school' => $school,
                'account' => $account,
                'agreed' => $agreed,
                'received' => $received,
                'balance' => max(0, $agreed - $received),
                'progress' => $agreed > 0 ? min(100, (int) round($received / $agreed * 100)) : 0,
            ];
        });

        return view('admin.school-payments.index', [
            'pageTitle' => 'School Payments',
            'rows' => $rows,
            'totals' => [
                'agreed' => $rows->sum('agreed'),
                'received' => $rows->sum('received'),
                'balance' => $rows->sum('balance'),
                'schools' => $rows->count(),
            ],
        ]);
    }

    public function show(Admin $school)
    {
        abort_unless(permit('admin.schoolPayments.index'), 403);
        $this->authorizeSchool($school);

        $account = SchoolPaymentAccount::firstOrNew(['school_id' => $school->id]);
        $agreementItems = old('items', $account->line_items ?? []);
        if (empty($agreementItems)) {
            $agreementItems = [[
                'name' => $account->exists && (float) $account->agreed_amount > 0 ? 'Previously agreed amount' : '',
                'quantity' => 1,
                'price' => $account->exists && (float) $account->agreed_amount > 0 ? $account->agreed_amount : '',
            ]];
        }
        $entries = SchoolPaymentEntry::where('school_id', $school->id)
            ->with('creator')->orderByDesc('paid_on')->orderByDesc('id')->get();
        $received = (float) $entries->sum('amount');

        return view('admin.school-payments.show', [
            'pageTitle' => $school->name . ' Payments', 'school' => $school,
            'account' => $account, 'entries' => $entries,
            'agreementItems' => $agreementItems,
            'received' => $received,
            'balance' => max(0, (float) $account->agreed_amount - $received),
            'canEdit' => permit('admin.schoolPayments.agreement'),
            'canAddPayment' => permit('admin.schoolPayments.payment'),
            'canEditPayment' => permit('admin.schoolPayments.editPayment'),
            'canDeletePayment' => permit('admin.schoolPayments.deletePayment'),
        ]);
    }

    public function saveAgreement(Request $request, Admin $school)
    {
        abort_unless(permit('admin.schoolPayments.agreement'), 403);
        $this->authorizeSchool($school);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'agreed_on' => ['nullable', 'date'],
            'agreement_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $items = array_map(function ($item) {
            $quantity = (float) $item['quantity'];
            $price = (float) $item['price'];
            return [
                'name' => trim($item['name']),
                'quantity' => $quantity,
                'price' => $price,
                'total' => round($quantity * $price, 2),
            ];
        }, $data['items']);
        $agreedAmount = round(array_sum(array_column($items, 'total')), 2);

        SchoolPaymentAccount::updateOrCreate(
            ['school_id' => $school->id],
            [
                'agreed_amount' => $agreedAmount,
                'line_items' => $items,
                'agreed_on' => $data['agreed_on'] ?? null,
                'agreement_note' => $data['agreement_note'] ?? null,
                'created_by' => auth()->guard('admin')->id(),
            ]
        );

        return redirect()->route('admin.schoolPayments.show', $school)->with('success', 'Quotation and agreed amount saved.');
    }

    public function storePayment(Request $request, Admin $school)
    {
        abort_unless(permit('admin.schoolPayments.payment'), 403);
        $this->authorizeSchool($school);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'paid_on' => ['required', 'date'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,upi,cheque,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(fn () => SchoolPaymentEntry::create($data + [
            'school_id' => $school->id,
            'created_by' => auth()->guard('admin')->id(),
        ]));

        return redirect()->route('admin.schoolPayments.show', $school)->with('success', 'Payment entry added.');
    }

    public function updatePayment(Request $request, Admin $school, SchoolPaymentEntry $payment)
    {
        abort_unless(permit('admin.schoolPayments.editPayment'), 403);
        $this->authorizeSchool($school);
        abort_unless((int) $payment->school_id === (int) $school->id, 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'paid_on' => ['required', 'date'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,upi,cheque,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $payment->update($data);

        return redirect()->route('admin.schoolPayments.show', $school)->with('success', 'Payment entry updated.');
    }

    public function destroyPayment(Admin $school, SchoolPaymentEntry $payment)
    {
        abort_unless(permit('admin.schoolPayments.deletePayment'), 403);
        $this->authorizeSchool($school);
        abort_unless((int) $payment->school_id === (int) $school->id, 404);
        $payment->delete();

        return redirect()->route('admin.schoolPayments.show', $school)->with('success', 'Payment entry deleted.');
    }

    private function authorizeSchool(Admin $school): void
    {
        abort_unless((int) $school->id !== 1, 404);
        if (auth()->guard('admin')->id() != 1) {
            abort_unless((int) auth()->guard('admin')->id() === (int) $school->id, 403);
        }
    }
}
