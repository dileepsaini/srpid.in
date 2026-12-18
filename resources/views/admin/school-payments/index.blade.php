@extends('admin.layouts.app')

@push('style')
<style>
    .sp-page { --sp-ink:#14243a; --sp-muted:#718096; --sp-line:#e8edf3; color:var(--sp-ink); }
    .sp-hero { background:linear-gradient(120deg,#123a62,#137a76); color:#fff; border-radius:18px; padding:24px; margin-bottom:20px; }
    .sp-hero h2 { color:#fff; margin:0 0 5px; font-weight:750; }
    .sp-hero p { margin:0; opacity:.82; }
    .sp-stat { height:100%; border:1px solid var(--sp-line); border-radius:16px; background:#fff; padding:17px; box-shadow:0 8px 25px rgba(20,36,58,.04); }
    .sp-stat-label { color:var(--sp-muted); font-size:.82rem; margin-bottom:8px; }
    .sp-stat-value { font-size:1.35rem; font-weight:750; line-height:1.2; }
    .sp-toolbar { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin:22px 0 12px; }
    .sp-school-card { height:100%; border:1px solid var(--sp-line); border-radius:16px; background:#fff; padding:18px; transition:transform .15s,box-shadow .15s; }
    .sp-school-card:hover { transform:translateY(-2px); box-shadow:0 12px 26px rgba(20,36,58,.08); }
    .sp-school-name { font-weight:700; font-size:1.03rem; margin-bottom:2px; }
    .sp-school-meta { color:var(--sp-muted); font-size:.82rem; }
    .sp-progress { height:8px; border-radius:20px; background:#edf1f5; overflow:hidden; margin:12px 0 8px; }
    .sp-progress span { display:block; height:100%; border-radius:20px; background:linear-gradient(90deg,#20a879,#69c98d); }
    .sp-amounts { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin:14px 0; }
    .sp-amount-label { color:var(--sp-muted); font-size:.75rem; }
    .sp-amount-value { font-weight:700; }
    .sp-pill { border-radius:99px; padding:5px 10px; font-size:.75rem; font-weight:650; background:#fff4de; color:#9a6400; }
    @media(max-width:575px) { .sp-hero{padding:19px;border-radius:14px}.sp-hero h2{font-size:1.25rem}.sp-stat{padding:14px}.sp-stat-value{font-size:1.12rem}.sp-school-card{padding:15px} }
</style>
@endpush

@section('panel')
<div class="sp-page">
    <div class="sp-hero">
        <h2>School payment tracker</h2>
        <p>Agreed amount, installments received, and remaining balance in one place.</p>
    </div>

    <div class="row g-3">
        <div class="col-6 col-xl-3"><div class="sp-stat"><div class="sp-stat-label">Schools tracked</div><div class="sp-stat-value">{{ number_format($totals['schools']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="sp-stat"><div class="sp-stat-label">Total agreed</div><div class="sp-stat-value">₹{{ number_format($totals['agreed'], 2) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="sp-stat"><div class="sp-stat-label">Total received</div><div class="sp-stat-value text-success">₹{{ number_format($totals['received'], 2) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="sp-stat"><div class="sp-stat-label">Total outstanding</div><div class="sp-stat-value text-danger">₹{{ number_format($totals['balance'], 2) }}</div></div></div>
    </div>

    <div class="sp-toolbar">
        <div><h4 class="mb-1">Schools</h4><div class="sp-school-meta">Open a school to record or review installments.</div></div>
        <div class="d-flex gap-2 w-100 w-md-auto">
            <input type="search" id="schoolPaymentSearch" value="{{ request('search') }}" class="form-control" placeholder="Search school" aria-label="Search school" autocomplete="off">
            <button class="btn btn-outline-secondary" type="button" id="clearSchoolPaymentSearch" aria-label="Clear search"><i class="las la-times"></i></button>
        </div>
    </div>

    <div class="row g-3" id="schoolPaymentCards">
        @forelse($rows as $row)
            <div class="col-12 col-md-6 col-xl-4" data-school-search="{{ strtolower($row->school->name . ' ' . $row->school->code . ' ' . $row->school->username) }}">
                <a href="{{ route('admin.schoolPayments.show', $row->school) }}" class="text-decoration-none text-reset">
                    <article class="sp-school-card">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div><div class="sp-school-name">{{ $row->school->name }}</div><div class="sp-school-meta">{{ $row->school->code ?: $row->school->username }}</div></div>
                            <span class="sp-pill">{{ $row->account && $row->agreed > 0 ? $row->progress . '% paid' : 'Set amount' }}</span>
                        </div>
                        <div class="sp-progress"><span style="width:{{ $row->progress }}%"></span></div>
                        <div class="sp-amounts">
                            <div><div class="sp-amount-label">Received</div><div class="sp-amount-value text-success">₹{{ number_format($row->received, 2) }}</div></div>
                            <div><div class="sp-amount-label">Agreed</div><div class="sp-amount-value">₹{{ number_format($row->agreed, 2) }}</div></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top pt-3">
                            <span class="sp-school-meta">Outstanding</span><strong class="{{ $row->balance > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($row->balance, 2) }}</strong>
                            <span class="btn btn-sm btn-light">Open ledger <i class="las la-arrow-right"></i></span>
                        </div>
                    </article>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="sp-stat text-center text-muted py-5">No schools found.</div></div>
        @endforelse
        <div class="col-12" id="schoolPaymentNoResults" style="display:none"><div class="sp-stat text-center text-muted py-5">No schools match your search.</div></div>
    </div>
</div>
@endsection

@push('script')
<script>
$(function () {
    const search = $('#schoolPaymentSearch');
    const cards = $('#schoolPaymentCards');
    let searchTimer;

    function filterSchoolCards() {
        const term = search.val().trim().toLocaleLowerCase();
        let visible = 0;
        cards.children('[data-school-search]').each(function () {
            const matches = !term || String($(this).data('school-search')).toLocaleLowerCase().includes(term);
            $(this).toggle(matches);
            if (matches) visible++;
        });
        $('#schoolPaymentNoResults').toggle(visible === 0);
    }

    search.on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(filterSchoolCards, 120);
    });
    $('#clearSchoolPaymentSearch').on('click', function () {
        search.val('').trigger('input').trigger('focus');
    });
    filterSchoolCards();
});
</script>
@endpush
