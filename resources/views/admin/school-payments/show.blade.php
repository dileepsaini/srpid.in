@extends('admin.layouts.app')

@push('style')
<style>
    .spl-page { --spl-ink:#14243a; --spl-muted:#718096; --spl-line:#e8edf3; color:var(--spl-ink); }
    .spl-top { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:18px; }
    .spl-school { font-weight:750; margin:0; }
    .spl-muted { color:var(--spl-muted); }
    .spl-card { border:1px solid var(--spl-line); border-radius:16px; background:#fff; box-shadow:0 8px 25px rgba(20,36,58,.04); }
    .spl-card-head { padding:16px 18px; border-bottom:1px solid var(--spl-line); font-weight:700; }
    .spl-card-body { padding:18px; }
    .spl-stat { padding:17px; height:100%; border-radius:15px; background:#f7f9fc; }
    .spl-stat small { display:block; color:var(--spl-muted); margin-bottom:7px; }
    .spl-stat strong { font-size:1.35rem; }
    .spl-entry { border:1px solid var(--spl-line); border-radius:14px; padding:15px; margin-bottom:12px; }
    .spl-entry:last-child { margin-bottom:0; }
    .spl-quote-table th { color:#64748b; font-size:.78rem; white-space:nowrap; }
    .spl-quote-table td { vertical-align:middle; }
    .spl-line-total { min-width:95px; font-weight:700; white-space:nowrap; }
    .spl-grand-total { background:#eff7ff; border-radius:12px; padding:15px; }
    .spl-method { display:inline-block; background:#edf7f4; color:#14735b; padding:4px 9px; border-radius:99px; font-size:.75rem; text-transform:capitalize; }
    .spl-form .form-control, .spl-form .form-select { min-height:45px; }
    @media(max-width:575px) { .spl-card-body{padding:14px}.spl-stat{padding:14px}.spl-stat strong{font-size:1.15rem}.spl-mobile-full{width:100%} }
</style>
@endpush

@section('panel')
<div class="spl-page">
    <div class="spl-top">
        <div><a href="{{ route('admin.schoolPayments.index') }}" class="spl-muted text-decoration-none"><i class="las la-arrow-left"></i> All schools</a><h3 class="spl-school mt-2">{{ $school->name }}</h3><div class="spl-muted">Payment agreement and installment ledger</div></div>
        @if($canAddPayment)<button class="btn btn-primary spl-mobile-full" type="button" data-bs-toggle="collapse" data-bs-target="#addPaymentForm"><i class="las la-plus"></i> Record payment</button>@endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="spl-stat"><small>Agreed total</small><strong>₹{{ number_format((float)$account->agreed_amount, 2) }}</strong></div></div>
        <div class="col-6 col-xl-3"><div class="spl-stat"><small>Total received</small><strong class="text-success">₹{{ number_format($received, 2) }}</strong></div></div>
        <div class="col-6 col-xl-3"><div class="spl-stat"><small>Balance due</small><strong class="{{ $balance > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($balance, 2) }}</strong></div></div>
        <div class="col-6 col-xl-3"><div class="spl-stat"><small>Installments</small><strong>{{ $entries->count() }}</strong></div></div>
    </div>

    @if($canAddPayment)
    <div class="collapse mb-4" id="addPaymentForm">
        <div class="spl-card">
            <div class="spl-card-head">Record a payment received</div>
            <div class="spl-card-body">
                <form method="POST" action="{{ route('admin.schoolPayments.payment', $school) }}" class="spl-form">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-md-4"><label class="form-label">Amount received <span class="text-danger">*</span></label><div class="input-group"><span class="input-group-text">₹</span><input name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ old('amount') }}" placeholder="70000" required></div></div>
                        <div class="col-12 col-md-4"><label class="form-label">Payment date <span class="text-danger">*</span></label><input name="paid_on" type="date" class="form-control" value="{{ old('paid_on', now()->toDateString()) }}" required></div>
                        <div class="col-12 col-md-4"><label class="form-label">Payment method</label><select name="payment_method" class="form-select"><option value="">Choose method</option><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="other">Other</option></select></div>
                        <div class="col-12 col-md-6"><label class="form-label">Transaction / receipt reference</label><input name="reference" class="form-control" maxlength="120" placeholder="Optional reference number"></div>
                        <div class="col-12 col-md-6"><label class="form-label">Note</label><input name="note" class="form-control" maxlength="2000" placeholder="Optional note about this payment"></div>
                        <div class="col-12"><button class="btn btn-primary w-100 w-md-auto" type="submit">Save payment</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <div class="spl-card">
                <div class="spl-card-head">Agreed amount and terms</div>
                <div class="spl-card-body">
                    @if($canEdit)
                        <form method="POST" action="{{ route('admin.schoolPayments.agreement', $school) }}" class="spl-form">
                            @csrf @method('PUT')
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><div><strong>Quotation items</strong><div class="spl-muted small">Enter quantity and unit price; totals calculate automatically.</div></div><button type="button" class="btn btn-sm btn-outline-primary" id="addQuoteItem"><i class="las la-plus"></i> Add row</button></div>
                            <div class="table-responsive">
                                <table class="table table-bordered spl-quote-table mb-3" id="quoteItemsTable">
                                    <thead><tr><th>Item / description</th><th style="width:100px">Qty</th><th style="width:140px">Price (₹)</th><th style="width:120px">Total (₹)</th><th style="width:48px"></th></tr></thead>
                                    <tbody>
                                        @foreach($agreementItems as $index => $item)
                                        <tr class="quote-item-row">
                                            <td><input name="items[{{ $index }}][name]" class="form-control" value="{{ $item['name'] ?? '' }}" placeholder="Item name" maxlength="255" required></td>
                                            <td><input name="items[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" class="form-control quote-qty" value="{{ $item['quantity'] ?? 1 }}" required></td>
                                            <td><input name="items[{{ $index }}][price]" type="number" min="0" step="0.01" class="form-control quote-price" value="{{ $item['price'] ?? '' }}" placeholder="0.00" required></td>
                                            <td class="spl-line-total">₹<span class="quote-row-total">0.00</span></td>
                                            <td><button type="button" class="btn btn-sm btn-light text-danger remove-quote-item" aria-label="Remove row"><i class="las la-trash"></i></button></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="spl-grand-total d-flex justify-content-between align-items-center mb-3"><span class="fw-semibold">Quotation total</span><strong class="fs-5">₹<span id="quoteGrandTotal">0.00</span></strong></div>
                            <div class="mb-3"><label class="form-label">Agreement date</label><input name="agreed_on" type="date" class="form-control" value="{{ old('agreed_on', optional($account->agreed_on)->format('Y-m-d')) }}"></div>
                            <div class="mb-3"><label class="form-label">Agreement note</label><textarea name="agreement_note" rows="3" maxlength="5000" class="form-control" placeholder="What was agreed with the school?">{{ old('agreement_note', $account->agreement_note) }}</textarea></div>
                            <button type="submit" class="btn btn-outline-primary w-100">Save agreement</button>
                        </form>
                    @else
                        <div class="spl-muted">Agreement date</div><div class="mb-3">{{ optional($account->agreed_on)->format('d M Y') ?: 'Not set' }}</div>
                        <div class="spl-muted">Note</div><div>{{ $account->agreement_note ?: 'No agreement note added.' }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="spl-card">
                <div class="spl-card-head d-flex justify-content-between align-items-center"><span>Payment history</span><span class="spl-muted fw-normal">{{ $entries->count() }} entries</span></div>
                <div class="spl-card-body">
                    @forelse($entries as $entry)
                        <article class="spl-entry">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div><strong class="fs-5">₹{{ number_format((float)$entry->amount, 2) }}</strong><div class="spl-muted mt-1">{{ $entry->paid_on->format('d M Y') }} @if($entry->payment_method)<span class="spl-method ms-1">{{ str_replace('_', ' ', $entry->payment_method) }}</span>@endif</div></div>
                                @if($canEditPayment || $canDeletePayment)
                                <div class="dropdown"><button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Payment actions"><i class="las la-ellipsis-v"></i></button><div class="dropdown-menu dropdown-menu-end">
                                    @if($canEditPayment)<button type="button" class="dropdown-item" data-bs-toggle="collapse" data-bs-target="#editPayment{{ $entry->id }}">Edit entry</button>@endif
                                    @if($canDeletePayment)<form method="POST" action="{{ route('admin.schoolPayments.deletePayment', [$school, $entry]) }}" onsubmit="return confirm('Delete this payment entry?')">@csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit">Delete entry</button></form>@endif
                                </div></div>
                                @endif
                            </div>
                            @if($entry->reference)<div class="spl-muted small mt-2">Reference: {{ $entry->reference }}</div>@endif
                            @if($entry->note)<div class="mt-2">{{ $entry->note }}</div>@endif
                            @if($entry->creator)<div class="spl-muted small mt-2">Recorded by {{ $entry->creator->name }}</div>@endif
                            @if($canEditPayment)
                            <div class="collapse mt-3" id="editPayment{{ $entry->id }}"><hr>
                                <form method="POST" action="{{ route('admin.schoolPayments.editPayment', [$school, $entry]) }}" class="spl-form">@csrf @method('PUT')
                                    <div class="row g-2"><div class="col-12 col-sm-6"><label class="form-label">Amount</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" value="{{ $entry->amount }}" required></div><div class="col-12 col-sm-6"><label class="form-label">Date</label><input name="paid_on" type="date" class="form-control" value="{{ $entry->paid_on->format('Y-m-d') }}" required></div><div class="col-12 col-sm-6"><label class="form-label">Method</label><select name="payment_method" class="form-select"><option value="">Choose method</option>@foreach(['cash'=>'Cash','bank_transfer'=>'Bank transfer','upi'=>'UPI','cheque'=>'Cheque','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected($entry->payment_method === $value)>{{ $label }}</option>@endforeach</select></div><div class="col-12 col-sm-6"><label class="form-label">Reference</label><input name="reference" class="form-control" value="{{ $entry->reference }}" maxlength="120"></div><div class="col-12"><label class="form-label">Note</label><input name="note" class="form-control" value="{{ $entry->note }}" maxlength="2000"></div><div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Update entry</button></div></div>
                                </form>
                            </div>
                            @endif
                        </article>
                    @empty
                        <div class="text-center py-5"><div class="fs-1 text-muted"><i class="las la-receipt"></i></div><h5>No payments recorded yet</h5><p class="spl-muted mb-0">Add the first amount received from this school to start the ledger.</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(function () {
    const tbody = $('#quoteItemsTable tbody');
    let nextQuoteItemIndex = tbody.find('.quote-item-row').length;

    function updateQuoteTotals() {
        let grandTotal = 0;
        tbody.find('.quote-item-row').each(function () {
            const quantity = parseFloat($(this).find('.quote-qty').val()) || 0;
            const price = parseFloat($(this).find('.quote-price').val()) || 0;
            const rowTotal = Math.round((quantity * price + Number.EPSILON) * 100) / 100;
            $(this).find('.quote-row-total').text(rowTotal.toFixed(2));
            grandTotal += rowTotal;
        });
        $('#quoteGrandTotal').text(grandTotal.toFixed(2));
    }

    $('#addQuoteItem').on('click', function () {
        const index = nextQuoteItemIndex++;
        tbody.append(`<tr class="quote-item-row">
            <td><input name="items[${index}][name]" class="form-control" placeholder="Item name" maxlength="255" required></td>
            <td><input name="items[${index}][quantity]" type="number" min="0.001" step="0.001" class="form-control quote-qty" value="1" required></td>
            <td><input name="items[${index}][price]" type="number" min="0" step="0.01" class="form-control quote-price" placeholder="0.00" required></td>
            <td class="spl-line-total">₹<span class="quote-row-total">0.00</span></td>
            <td><button type="button" class="btn btn-sm btn-light text-danger remove-quote-item" aria-label="Remove row"><i class="las la-trash"></i></button></td>
        </tr>`);
        updateQuoteTotals();
        tbody.find('.quote-item-row').last().find('input[name$="[name]"]').trigger('focus');
    });

    tbody.on('input', '.quote-qty, .quote-price', updateQuoteTotals);
    tbody.on('click', '.remove-quote-item', function () {
        if (tbody.find('.quote-item-row').length === 1) {
            $(this).closest('tr').find('input').val('');
            $(this).closest('tr').find('.quote-qty').val('1');
        } else {
            $(this).closest('tr').remove();
        }
        updateQuoteTotals();
    });

    $('#quoteItemsTable').closest('form').on('submit', function () {
        tbody.find('.quote-item-row').each(function (index) {
            $(this).find('input').each(function () {
                this.name = this.name.replace(/items\[\d+\]/, 'items[' + index + ']');
            });
        });
    });

    updateQuoteTotals();
});
</script>
@endpush
