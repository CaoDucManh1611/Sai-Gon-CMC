<?php

namespace App\Support;

class UiFormat
{
    public static function money(int|float|string|null $value): string
    {
        $decimal = bcadd(is_float($value) ? sprintf('%.2F', $value) : (string) ($value ?? 0), '0', 2);
        $negative = bccomp($decimal, '0', 2) < 0;
        $absolute = $negative ? bcsub('0', $decimal, 2) : $decimal;
        [$whole, $fraction] = explode('.', $absolute);
        if ($fraction[0] >= '5') {
            $whole = bcadd($whole, '1', 0);
        }
        if ($negative && bccomp($whole, '0', 0) > 0) {
            $whole = '-'.$whole;
        }

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);
    }

    public static function lineTotal(int|float|string $unitPrice, int|float|string $quantity): string
    {
        return bcadd(bcmul((string) $unitPrice, (string) $quantity, 3), '0.500', 0);
    }

    public static function quantityStep(string $unit): string
    {
        return in_array($unit, ['m³', 'kg'], true) ? '0.001' : '1';
    }

    public static function quantity(int|float|string|null $value): string
    {
        $formatted = number_format((float) ($value ?? 0), 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    public static function inputQuantity(int|float|string|null $value): string
    {
        $formatted = number_format((float) ($value ?? 0), 3, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    public static function status(?string $status): string
    {
        return [
            'requested' => 'Chờ xử lý', 'draft' => 'Bản nháp', 'sent' => 'Đã gửi',
            'accepted' => 'Đã chấp nhận', 'pending' => 'Chờ duyệt',
            'confirmed' => 'Khách đã xác nhận', 'disputed' => 'Khách báo chênh lệch',
            'customer_confirmation' => 'Khách xác nhận', 'customer_dispute' => 'Khách báo chênh lệch',
            'accounting_resolution' => 'Kế toán ghi cách xử lý',
            'pending_approval' => 'Chờ phê duyệt', 'approved' => 'Đã duyệt',
            'rejected' => 'Đã từ chối', 'changes_requested' => 'Yêu cầu chỉnh sửa',
            'signed' => 'Đã ký', 'cancelled' => 'Đã hủy',
            'awaiting_confirmation' => 'Chờ xác nhận', 'awaiting_contract' => 'Chờ lập hợp đồng',
            'awaiting_payment' => 'Chờ thanh toán', 'ready_to_issue' => 'Chờ xuất kho',
            'ready_to_ship' => 'Sẵn sàng giao', 'shipping' => 'Đang giao',
            'planned' => 'Đã lên lịch', 'picked_up' => 'Đã nhận hàng để giao',
            'delivered' => 'Đã giao', 'delivery_incident' => 'Giao hàng gặp sự cố',
            'collected' => 'Đã thu hồi', 'inspected' => 'Đã kiểm tra', 'completed' => 'Hoàn tất',
            'received' => 'Đã nhập kho', 'open' => 'Đang xử lý',
            'resolved' => 'Đã xử lý', 'settled' => 'Đã thanh toán đủ',
            'incident' => 'Giao hàng gặp sự cố', 'replacement_incident' => 'Giao hàng thay thế gặp sự cố', 'replacement_shipping' => 'Đang giao hàng thay thế',
        ][$status ?? ''] ?? 'Đang xử lý';
    }
}
