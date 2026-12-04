@extends('layouts.app')

@section('title', 'Add Voucher')

@section('content')

<div class="main-content-inner">

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="article">

        <div class="article-heading flex-heading">
            <h5>New Voucher Entry</h5>
        </div>

        <div class="article-content">

            <form method="POST"
                  action="{{ route('vouchers_store') }}"
                  id="voucherForm">

                @csrf

                {{-- Voucher Type --}}
                <div class="row mb-4">
                    <div class="col-12">

                        <label class="form-label fw-bold">
                            Voucher Type <span class="text-danger">*</span>
                        </label>

                        <div class="d-flex flex-wrap" style="gap:10px;">

                            <button type="button"
                                    class="voucher-type-btn credit-btn"
                                    id="btn_credit"
                                    onclick="selectVoucherType('CR')">

                                <i class="bi bi-arrow-down-circle-fill"></i>
                                CREDIT <small>/ Received</small>

                            </button>

                            <button type="button"
                                    class="voucher-type-btn debit-btn"
                                    id="btn_debit"
                                    onclick="selectVoucherType('DR')">

                                <i class="bi bi-arrow-up-circle-fill"></i>
                                DEBIT <small>/ Paid</small>

                            </button>

                        </div>

                        <input type="hidden"
                               name="voucher_type"
                               id="voucher_type"
                               value="{{ old('voucher_type') }}">

                    </div>
                </div>

                <div class="row">

                    {{-- Party Name --}}
                    <div class="col-lg-6 col-md-6 mb-3">

                        <label class="form-label fw-bold">
                            Party Name <span class="text-danger">*</span>
                        </label>

                        <select name="party_id"
                                id="party_id"
                                class="form-control"
                                required>

                            <option value="">-- Select Party --</option>

                            @foreach($parties as $party)
                                <option value="{{ $party->id }}"
                                    {{ old('party_id') == $party->id ? 'selected' : '' }}>
                                    {{ $party->company_name }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- PO / SO / Token --}}
                    <div class="col-lg-6 col-md-6 mb-3">

                        <label class="form-label fw-bold">
                            Select Order (PO / SO) & Token
                            <span id="po_loading"
                                  style="display:none;color:#007bff;">
                                Loading Orders...
                            </span>
                        </label>

                        <select name="po_token_select"
                                id="po_token_select"
                                class="form-control"
                                onchange="onPoTokenChange(this)">

                            <option value="">-- Select Party First --</option>

                        </select>

                        <small id="po_hint" class="text-muted d-block mt-1">
                            Select a party first. You can also enter a direct voucher.
                        </small>

                        <input type="hidden" name="po_id" id="po_id">
                        <input type="hidden" name="so_id" id="so_id">
                        <input type="hidden" name="token_no" id="token_no">

                    </div>

                    {{-- Voucher Date --}}
                    <div class="col-lg-6 col-md-6 mb-3">

                        <label class="form-label fw-bold">
                            Voucher Date <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="voucher_date"
                               id="voucher_date"
                               class="form-control"
                               value="{{ old('voucher_date', date('Y-m-d')) }}"
                               required>

                    </div>

                    {{-- Amount --}}
                    <div class="col-lg-6 col-md-6 mb-3">

                        <label class="form-label fw-bold">
                            Amount (₹) <span class="text-danger">*</span>
                        </label>

                        <input type="number"
                               name="amount"
                               id="amount"
                               class="form-control"
                               placeholder="0.00"
                               step="0.01"
                               min="0.01"
                               value="{{ old('amount') }}"
                               required>

                    </div>

                    {{-- Payment Mode --}}
                    <div class="col-lg-6 col-md-6 mb-3">

                        <label class="form-label fw-bold">
                            Payment Mode <span class="text-danger">*</span>
                        </label>

                        <select name="payment_mode"
                                id="payment_mode"
                                class="form-control"
                                required>

                            <option value="">-- Select Mode --</option>

                            @foreach(['Cash', 'Cheque', 'NEFT', 'RTGS', 'IMPS', 'UPI', 'DD'] as $mode)
                                <option value="{{ $mode }}"
                                    {{ old('payment_mode') == $mode ? 'selected' : '' }}>
                                    {{ $mode == 'DD' ? 'Demand Draft' : $mode }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- Cheque / Reference Number --}}
                    <div class="col-lg-6 col-md-6 mb-3"
                         id="cheque_field"
                         style="display:none;">

                        <label class="form-label fw-bold">
                            Cheque / Ref. No.
                        </label>

                        <input type="text"
                               name="cheque_no"
                               id="cheque_no"
                               class="form-control"
                               placeholder="Cheque or Reference Number"
                               value="{{ old('cheque_no') }}">

                    </div>

                    {{-- Narration --}}
                    <div class="col-lg-12 mb-3">

                        <label class="form-label fw-bold">
                            Narration / Remarks
                        </label>

                        <textarea name="narration"
                                  id="narration"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Enter narration or remarks...">{{ old('narration') }}</textarea>

                    </div>

                </div>

                {{-- Summary --}}
                <div class="row mb-3"
                     id="summaryCard"
                     style="display:none;">

                    <div class="col-12">

                        <div id="summaryBox">

                            <div class="d-flex justify-content-between align-items-center">

                                <span id="summaryLabel"></span>

                                <span id="summaryAmount">₹ 0.00</span>

                            </div>

                        </div>

                    </div>

                </div>

                {{-- Buttons --}}
                <div class="row">
                    <div class="col-12">

                        <button type="submit"
                                class="btn btn-basic"
                                id="submitBtn">

                            <i class="bi bi-check-circle"></i>
                            Save Voucher

                        </button>

                        <a href="{{ url()->previous() }}"
                           class="btn btn-secondary ml-2">
                            Cancel
                        </a>

                    </div>
                </div>

            </form>

        </div>
    </div>

</div>


<style>
.voucher-type-btn {
    cursor: pointer;
    border: 2px solid;
    border-radius: 8px;
    padding: 9px 18px;
    text-align: center;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all .3s;
    background: #fff;
}

.voucher-type-btn i {
    font-size: 18px;
}

.credit-btn {
    border-color: #28a745;
    color: #28a745;
}

.debit-btn {
    border-color: #dc3545;
    color: #dc3545;
}

.active-credit {
    background: #28a745 !important;
    color: #fff !important;
}

.active-debit {
    background: #dc3545 !important;
    color: #fff !important;
}

#summaryBox {
    border-radius: 10px;
    padding: 15px 20px;
    color: #fff;
    font-size: 1rem;
}

#summaryLabel {
    font-size: 1.1rem;
    font-weight: bold;
}

#summaryAmount {
    font-size: 1.4rem;
    font-weight: 700;
}

/* Normal party dropdown */
#party_id {
    width: 100%;
    min-height: 38px;
}
</style>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const partySelect = document.getElementById('party_id');
    const amountInput = document.getElementById('amount');
    const paymentMode = document.getElementById('payment_mode');
    const voucherForm = document.getElementById('voucherForm');

    // Party change - no jQuery or Select2 required
    partySelect.addEventListener('change', function () {
        fetchPartyPos(this.value);
    });

    // Amount summary
    amountInput.addEventListener('input', updateSummary);

    // Payment mode
    paymentMode.addEventListener('change', function () {

        const mode = this.value;
        const field = document.getElementById('cheque_field');

        if (['Cheque', 'DD', 'NEFT', 'RTGS', 'IMPS'].includes(mode)) {
            field.style.display = 'block';
        } else {
            field.style.display = 'none';
            document.getElementById('cheque_no').value = '';
        }

    });

    paymentMode.dispatchEvent(new Event('change'));

    // Restore voucher type
    const oldType = document.getElementById('voucher_type').value;

    if (oldType) {
        selectVoucherType(oldType);
    }

    // Restore party orders after validation redirect
    if (partySelect.value) {
        fetchPartyPos(partySelect.value);
    }

    // Form validation
    voucherForm.addEventListener('submit', function (e) {

        if (!document.getElementById('voucher_type').value) {

            e.preventDefault();

            alert('Please select Credit or Debit voucher type.');

            return false;
        }

    });

});


// Voucher Type
function selectVoucherType(type) {

    document.getElementById('voucher_type').value = type;

    const credit = document.getElementById('btn_credit');
    const debit = document.getElementById('btn_debit');

    credit.classList.remove('active-credit');
    debit.classList.remove('active-debit');

    if (type === 'CR') {
        credit.classList.add('active-credit');
        document.getElementById('summaryBox').style.background =
            'linear-gradient(135deg,#28a745,#20c997)';
        document.getElementById('summaryLabel').innerText =
            'Credit Voucher (Amount Received)';
    } else {
        debit.classList.add('active-debit');
        document.getElementById('summaryBox').style.background =
            'linear-gradient(135deg,#dc3545,#e83e8c)';
        document.getElementById('summaryLabel').innerText =
            'Debit Voucher (Amount Paid)';
    }

    updateSummary();
}


// Amount Summary
function updateSummary() {

    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const type = document.getElementById('voucher_type').value;
    const card = document.getElementById('summaryCard');

    if (type && amount > 0) {

        card.style.display = 'block';

        document.getElementById('summaryAmount').innerText =
            '₹ ' + amount.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

    } else {
        card.style.display = 'none';
    }
}


// Fetch Party Orders
function fetchPartyPos(partyId) {

    const select = document.getElementById('po_token_select');
    const loading = document.getElementById('po_loading');
    const hint = document.getElementById('po_hint');

    document.getElementById('po_id').value = '';
    document.getElementById('so_id').value = '';

    if (!partyId) {
        select.innerHTML =
            '<option value="">-- Select Party First --</option>';
        return;
    }

    loading.style.display = 'inline';
    select.disabled = true;

    fetch('{{ route("get_party_pos") }}?party_id=' +
        encodeURIComponent(partyId), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Unable to load orders');
            }
            return response.json();
        })
        .then(res => {

            loading.style.display = 'none';
            select.disabled = false;
            select.innerHTML = '';

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.text = '-- Select Order --';
            select.appendChild(defaultOpt);

            if (res.status && res.data && res.data.length > 0) {

                res.data.forEach(item => {
                    console.log('item----------------', item);
                    const opt = document.createElement('option');
                    const qty = parseFloat(item.qty || 0);
                    const rate = parseFloat(item.rate || 0);
                    opt.value = (item.order_type || '') + '_' +
                        (item.po_id || item.so_id || '');

                    // opt.text = item.label + ' (' + parseFloat(qty.toFixed(3)) + ' × ' + parseFloat(rate.toFixed(2)) + ')';
                    opt.text = item.label;

                    opt.dataset.amount = item.amount || 0;
                    opt.dataset.poid = item.po_id || '';
                    opt.dataset.soid = item.so_id || '';
                    opt.dataset.ordertype = item.order_type || 'PO';
                    opt.dataset.suggestedtype = item.suggested_type || '';
                    opt.dataset.ispaid = item.is_paid ? '1' : '0';
                    opt.dataset.total = item.total_bill || 0;
                    opt.dataset.paid = item.already_paid || 0;
                    opt.dataset.pending = item.pending_amount || 0;

                    select.appendChild(opt);

                });

                hint.innerText =
                    'Found ' + res.data.length + ' order record(s).';

                hint.className = 'text-success d-block mt-1';

            } else {

                hint.innerText =
                    'No order records returned. You can enter a direct voucher.';

                hint.className = 'text-muted d-block mt-1';

            }

            const direct = document.createElement('option');
            direct.value = 'direct';
            direct.text = '-- Direct Voucher (Without Order Link) --';
            select.appendChild(direct);

        })
        .catch(error => {

            loading.style.display = 'none';
            select.disabled = false;

            select.innerHTML =
                '<option value="">-- Failed to load Orders --</option>';

            hint.innerText = error.message;
            hint.className = 'text-danger d-block mt-1';

        });
}


// Order Selection
function onPoTokenChange(selectEl) {

    const selected = selectEl.options[selectEl.selectedIndex];

    const amount = document.getElementById('amount');
    const poId = document.getElementById('po_id');
    const soId = document.getElementById('so_id');
    const hint = document.getElementById('po_hint');

    if (selected && selected.value && selected.value !== 'direct') {

        amount.value = parseFloat(selected.dataset.amount) || 0;

        poId.value = selected.dataset.poid || '';
        soId.value = selected.dataset.soid || '';

        if (selected.dataset.suggestedtype) {
            selectVoucherType(selected.dataset.suggestedtype);
        }

        const total = parseFloat(selected.dataset.total) || 0;
        const paid = parseFloat(selected.dataset.paid) || 0;
        const pending = parseFloat(selected.dataset.pending) || 0;

        const orderType = selected.dataset.ordertype === 'SO'
            ? 'Sale Order'
            : 'Purchase Order';

        if (selected.dataset.ispaid === '1') {

            hint.innerText = orderType + ' already fully paid.';

        } else if (paid > 0) {

            hint.innerText =
                orderType + ' partially paid. Paid: ₹ ' +
                paid.toLocaleString('en-IN') +
                ' | Remaining: ₹ ' +
                pending.toLocaleString('en-IN');

        } else {

            hint.innerText =
                orderType + ' Bill Amount: ₹ ' +
                total.toLocaleString('en-IN');
        }

        updateSummary();

    } else {

        poId.value = '';
        soId.value = '';

        if (selected && selected.value === 'direct') {
            amount.value = '';
        }

        hint.innerText = 'Enter amount manually for direct voucher.';

        updateSummary();
    }
}
</script>

@endsection
