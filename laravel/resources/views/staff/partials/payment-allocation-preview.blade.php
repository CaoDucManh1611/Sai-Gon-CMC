@php
    $allocationPreviewData = collect($scheduleRows)->map(fn ($row) => [
        'sequence' => (int) $row->sequence,
        'label' => (string) $row->label,
        'remaining' => (string) $row->remaining_amount,
    ])->values();
@endphp
@if($allocationPreviewData->isNotEmpty())
    <div class="small w-100" data-payment-allocation-preview data-installments="{{ $allocationPreviewData->toJson() }}">
        <strong>Phân bổ dự kiến theo thứ tự:</strong>
        <ul class="mb-1 ps-3" data-allocation-preview-list><li>Nhập số tiền để xem từng đợt.</li></ul>
        <span aria-live="polite" data-allocation-preview-status></span>
    </div>
@endif
@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-payment-allocation-preview]').forEach((preview) => {
                const form = preview.closest('form');
                const amountInput = form.querySelector('[data-payment-amount]');
                const list = preview.querySelector('[data-allocation-preview-list]');
                const status = preview.querySelector('[data-allocation-preview-status]');
                const installments = JSON.parse(preview.dataset.installments);
                const integer = (value) => {
                    const text = String(value);
                    if (/^\d+$/.test(text)) return BigInt(text);
                    if (/^\d+\.0+$/.test(text)) return BigInt(text.split('.')[0]);
                    return null;
                };
                const format = (amount) => amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                amountInput.addEventListener('input', () => {
                    let remaining = integer(amountInput.value || '0');
                    list.replaceChildren();
                    if (remaining === null) {
                        list.innerHTML = '<li>Số tiền phải là số nguyên VND.</li>';
                        status.textContent = '';
                        return;
                    }
                    if (remaining <= 0n) {
                        list.innerHTML = '<li>Nhập số tiền để xem từng đợt.</li>';
                        status.textContent = '';
                        return;
                    }
                    installments.forEach((installment) => {
                        const available = integer(installment.remaining);
                        if (available === null) return;
                        const allocated = remaining < available ? remaining : available;
                        if (allocated <= 0n) return;
                        const item = document.createElement('li');
                        item.textContent = `${installment.sequence}. ${installment.label}: ${format(allocated)} ₫`;
                        list.append(item);
                        remaining -= allocated;
                    });
                    status.textContent = remaining > 0n
                        ? `Vượt lịch còn phải thu ${format(remaining)} ₫; không thể ghi nhận.`
                        : 'Số tiền sẽ được phân bổ hết vào lịch trên.';
                });
            });
        });
    </script>
@endonce
