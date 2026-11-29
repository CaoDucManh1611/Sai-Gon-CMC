@extends('layouts.staff')
@section('title', 'Chuyển khoản VietQR | Sài Gòn CMC')
@section('content')
<div class="container-fluid container-wide pb-5">
    <div class="page-intro"><h1 class="page-title">Chuyển khoản VietQR</h1><p class="page-subtitle">Tạo QR để khách chuyển khoản. Chỉ xác nhận sau khi đối chiếu tiền đã vào tài khoản ngân hàng.</p></div>
    <section class="mb-5"><h2 class="h5">Tạo yêu cầu chuyển khoản</h2>
        @if($accounts->isEmpty())
            <p class="order-card">Chưa có tài khoản nhận tiền đang hoạt động. Quản trị viên cần cấu hình tài khoản VietQR.</p>
        @elseif($debts->isEmpty())
            <p class="order-card">Không có khoản phải thu mới đủ điều kiện. Các khoản đang có yêu cầu QR chờ xử lý được hiển thị bên dưới.</p>
        @else
            @php($firstDebt = $debts->first())
            <form class="order-card row g-3" method="post" action="{{ route('staff.vietqr.create') }}" id="vietqr-create-form">@csrf
                <div class="col-md-5"><label class="form-label">Khoản phải thu<select class="form-select" name="debt_id" id="vietqr-debt" required>
                    @foreach($debts as $debt)
                        <option value="{{ $debt->id }}" data-remaining="{{ bccomp(bcsub((string) $debt->amount, (string) $debt->paid, 0), '1', 0) > 0 ? bcsub((string) $debt->amount, (string) $debt->paid, 0) : '1' }}">{{ $debt->code }} @if($debt->order_code)· {{ $debt->order_code }}@endif · còn {{ \App\Support\UiFormat::money(bcsub((string) $debt->amount, (string) $debt->paid, 2)) }} ₫</option>
                    @endforeach
                </select></label></div>
                <div class="col-md-4"><label class="form-label">Tài khoản nhận<select class="form-select" name="bank_account_id" required>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->bank_name }} · {{ $account->account_no }} · {{ $account->account_name }}</option>@endforeach</select></label></div>
                <div class="col-md-3"><label class="form-label">Số tiền (VND)<input class="form-control" type="number" name="amount" id="vietqr-amount" aria-describedby="vietqr-amount-help" min="1" step="1" max="{{ bccomp(bcsub((string) $firstDebt->amount, (string) $firstDebt->paid, 0), '1', 0) > 0 ? bcsub((string) $firstDebt->amount, (string) $firstDebt->paid, 0) : '1' }}" value="{{ bccomp(bcsub((string) $firstDebt->amount, (string) $firstDebt->paid, 0), '1', 0) > 0 ? bcsub((string) $firstDebt->amount, (string) $firstDebt->paid, 0) : '1' }}" required></label></div>
                <div class="col-12"><p id="vietqr-amount-help" class="small muted">Số tiền thanh toán phải là số nguyên VND.</p><button class="btn btn-dark">Tạo VietQR cho khách</button></div>
            </form>
            <script>
                (() => {
                    const debtSelect = document.getElementById('vietqr-debt');
                    const amountInput = document.getElementById('vietqr-amount');
                    debtSelect?.addEventListener('change', () => {
                        const remaining = debtSelect.selectedOptions[0]?.dataset.remaining;
                        if (remaining) {
                            amountInput.max = remaining;
                            amountInput.value = remaining;
                        }
                    });
                })();
            </script>
        @endif
    </section>
    <section><h2 class="h5">Yêu cầu chuyển khoản</h2>
        @forelse($requests as $transfer)
            <article class="order-card mb-3"><div class="d-flex justify-content-between gap-3 flex-wrap"><div class="flex-grow-1"><strong>{{ $transfer->code }}</strong> · {{ $transfer->customer_name }} · {{ $transfer->debt_code }}<p class="mb-1">{{ \App\Support\UiFormat::money($transfer->amount) }} ₫ · {{ $transfer->bank_name }} · {{ $transfer->account_no }}</p><p class="small muted mb-0">Nội dung: <strong>{{ $transfer->transfer_content }}</strong> · {{ ['pending'=>'Chờ khách chuyển','claimed'=>'Khách báo đã chuyển, chờ đối chiếu','confirmed'=>'Đã xác nhận tiền','cancelled'=>'Đã hủy'][$transfer->status] ?? $transfer->status }}</p>
                    @if(in_array($transfer->status, ['pending', 'claimed'], true))
                        @if($transfer->qr_data_uri)<img src="{{ $transfer->qr_data_uri }}" class="img-fluid mt-3 border rounded p-2" width="280" height="280" alt="Mã VietQR {{ $transfer->code }}" loading="eager">@else<p class="small text-danger mt-3 mb-0">Không tạo được ảnh QR. Kiểm tra cấu hình tài khoản ngân hàng.</p>@endif
                    @endif
                    @if($transfer->customer_reference)<p class="small mb-0">Mã khách cung cấp: {{ $transfer->customer_reference }}</p>@endif @if($transfer->bank_reference)<p class="small mb-0">Mã ngân hàng đối chiếu: {{ $transfer->bank_reference }}</p>@endif @if($transfer->rejected_reason)<p class="small mb-0">Lý do hủy: {{ $transfer->rejected_reason }}</p>@endif</div>
                @if(in_array($transfer->status, ['pending','claimed'], true))<div class="d-flex gap-2 flex-wrap align-items-start"><form method="post" action="{{ route('staff.vietqr.confirm', $transfer->id) }}" data-confirm-vietqr>@csrf<label class="form-label">Mã giao dịch trên sao kê<input class="form-control" name="bank_reference" maxlength="100" required></label><button class="btn btn-dark">Xác nhận đã nhận tiền</button></form><form method="post" action="{{ route('staff.vietqr.cancel', $transfer->id) }}">@csrf<label class="form-label">Lý do hủy<input class="form-control" name="reason" maxlength="500" required></label><button class="btn btn-outline-danger">Hủy yêu cầu</button></form></div>@endif</div></article>
        @empty<p>Chưa có yêu cầu chuyển khoản.</p>@endforelse
    </section>
</div>

<div class="modal fade" id="confirmVietqrModal" tabindex="-1" aria-labelledby="confirmVietqrTitle" aria-describedby="confirmVietqrDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="confirmVietqrTitle">Xác nhận đã nhận tiền</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
        <div class="modal-body"><p id="confirmVietqrDescription" class="mb-0">Bạn đã đối chiếu mã giao dịch và kiểm tra tiền thực nhận trong tài khoản ngân hàng? Chỉ xác nhận khi tiền đã vào đúng tài khoản.</p></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Quay lại</button><button type="button" class="btn btn-dark" data-confirm-vietqr-submit>Xác nhận đã nhận tiền</button></div>
    </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const element = document.getElementById('confirmVietqrModal');
    const modal = new bootstrap.Modal(element);
    const confirmButton = element.querySelector('[data-confirm-vietqr-submit]');
    let pendingForm = null;
    let approvedForm = null;
    document.querySelectorAll('[data-confirm-vietqr]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (approvedForm === form) {
                approvedForm = null;
                return;
            }
            event.preventDefault();
            pendingForm = form;
            confirmButton.disabled = false;
            modal.show();
        });
    });
    confirmButton.addEventListener('click', () => {
        if (!pendingForm || !pendingForm.reportValidity()) return;
        confirmButton.disabled = true;
        approvedForm = pendingForm;
        pendingForm.requestSubmit();
        modal.hide();
    });
    element.addEventListener('hidden.bs.modal', () => { pendingForm = null; });
});
</script>
@endsection
