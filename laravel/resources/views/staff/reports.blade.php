@extends('layouts.staff')
@section('title','Báo cáo | Sài Gòn CMC')
@section('content')
<div class="container-fluid container-wide pb-5"><div class="page-intro"><h1 class="page-title">Báo cáo thống kê</h1><p class="page-subtitle">Chọn kỳ báo cáo để tổng hợp số liệu; mở từng bản ghi để xem hoặc xuất chứng từ.</p></div>
@if(auth()->user()->hasPermission('reports.create') && $allowedTypes)<form method="post" action="{{ route('staff.reports.create') }}" class="order-card d-flex flex-wrap gap-3 align-items-end staff-report-create">@csrf
    <label>Loại báo cáo<select class="form-select @error('type') is-invalid @enderror" name="type">@foreach($allowedTypes as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ['sales'=>'Kinh doanh','inventory'=>'Tồn kho','finance'=>'Tài chính','logistics'=>'Giao nhận'][$type] }}</option>@endforeach</select>@error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror</label>
    <label>Kỳ báo cáo<select class="form-select" name="period_preset"><option value="custom" @selected(old('period_preset', 'custom') === 'custom')>Tùy chọn ngày</option><option value="day" @selected(old('period_preset') === 'day')>Hôm nay</option><option value="month" @selected(old('period_preset') === 'month')>Tháng này</option><option value="quarter" @selected(old('period_preset') === 'quarter')>Quý này</option><option value="year" @selected(old('period_preset') === 'year')>Năm này</option></select></label>
    <label>Từ ngày<input class="form-control @error('from_date') is-invalid @enderror" type="date" name="from_date" value="{{ old('from_date', now()->startOfMonth()->toDateString()) }}" aria-label="Từ ngày" required>@error('from_date')<span class="invalid-feedback">{{ $message }}</span>@enderror</label>
    <label>Đến ngày<input class="form-control @error('to_date') is-invalid @enderror" type="date" name="to_date" value="{{ old('to_date', now()->toDateString()) }}" aria-label="Đến ngày" required>@error('to_date')<span class="invalid-feedback">{{ $message }}</span>@enderror</label>
    <label>Nhóm vật liệu<select class="form-select" name="category_id"><option value="">Tất cả</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Khách hàng<select class="form-select" name="customer_id"><option value="">Tất cả</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>@endforeach</select></label>
    <label>Nhân viên xác nhận đơn<select class="form-select" name="staff_id"><option value="">Tất cả</option>@foreach($staffMembers as $member)<option value="{{ $member->id }}" @selected(old('staff_id') == $member->id)>{{ $member->name }}</option>@endforeach</select></label>
    <label>Nhà cung cấp vật liệu<select class="form-select" name="supplier_id"><option value="">Tất cả</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
    <button class="btn btn-dark">Lập báo cáo</button>
    @if($errors->any())<p class="w-100 text-danger" role="alert">{{ $errors->first() }}</p>@endif
</form>@endif<h2 class="staff-list-title">Báo cáo đã lập</h2><div class="staff-record-list staff-report-list" tabindex="0" role="region" aria-label="Danh sách báo cáo">
@php($reportLabels=['finance'=>'Tài chính','inventory'=>'Tồn kho','sales'=>'Kinh doanh','logistics'=>'Giao nhận'])
@php($reportStatuses=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Cần đối soát'])
@forelse($reports as $report)<details class="order-card"><summary><strong>{{ $report->code }}</strong> · {{ $reportLabels[$report->type] ?? $report->type }} · {{ \Carbon\Carbon::parse($report->from_date)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($report->to_date)->format('d/m/Y') }} · {{ $reportStatuses[$report->status] ?? $report->status }}</summary><div class="pt-3">
@if($report->type === 'sales')
@php($salesSnapshot = json_decode($report->snapshot, true))
@php($deliveredValue = collect($salesSnapshot['orders'] ?? [])->where('status', 'delivered')->reduce(fn ($sum, $row) => bcadd($sum, (string) $row['total'], 0), '0'))
<p><strong>Giá trị đơn đã giao: {{ \App\Support\UiFormat::money($deliveredValue) }} ₫</strong></p>
<p class="small text-secondary">Tổng hợp các đơn được tạo trong kỳ và đã giao tại thời điểm lập báo cáo; chưa khấu trừ đổi trả. Số đã thu được trình bày riêng theo từng đơn.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Đơn hàng</th><th>Trạng thái</th><th>Tổng tiền</th><th>Đã thu</th></tr></thead><tbody>
@forelse($salesSnapshot['orders'] ?? [] as $row)
<tr><td>{{ $row['code'] }}</td><td>{{ \App\Support\UiFormat::status($row['status']) }}</td><td>{{ \App\Support\UiFormat::money($row['total']) }} ₫</td><td>{{ \App\Support\UiFormat::money($row['paid']) }} ₫</td></tr>
@empty<tr><td colspan="4">Không có đơn hàng trong kỳ và bộ lọc đã chọn.</td></tr>@endforelse
</tbody></table></div>
@endif
<?php
    $reportSnapshot = json_decode($report->snapshot, true);
    $sectionNames = ['payments'=>'Thanh toán trong kỳ', 'debts'=>'Công nợ đến cuối kỳ', 'stock'=>'Tồn kho cuối kỳ', 'movements'=>'Biến động kho trong kỳ', 'contracts'=>'Hợp đồng', 'shipments'=>'Chuyến giao hàng', 'returns'=>'Hàng đổi trả'];
    $fieldNames = ['method'=>'Phương thức', 'transactions'=>'Số giao dịch', 'amount'=>'Giá trị', 'direction'=>'Loại công nợ', 'paid'=>'Đã thanh toán / cấn trừ', 'warehouse'=>'Kho', 'product'=>'Mã vật liệu', 'product_id'=>'Mã vật liệu', 'quantity'=>'Số lượng', 'minimum_stock'=>'Tồn tối thiểu', 'change'=>'Thay đổi', 'created_at'=>'Ngày tạo', 'code'=>'Mã chứng từ', 'status'=>'Trạng thái', 'total'=>'Tổng tiền', 'carrier_name'=>'Đơn vị vận chuyển', 'delivered_at'=>'Ngày giao', 'credit_amount'=>'Giá trị ghi có'];
?>
@foreach($reportSnapshot ?? [] as $section => $rows)
@continue($section === 'orders' && $report->type === 'sales')
<h3 class="h6 mt-3">{{ $sectionNames[$section] ?? $section }}</h3>
@if(count($rows))
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr>
@foreach(array_keys((array) $rows[0]) as $field)<th>{{ $fieldNames[$field] ?? $field }}</th>@endforeach
@if($section === 'debts')<th>Còn lại</th>@endif
</tr></thead><tbody>
@foreach($rows as $row)<tr>
@foreach($row as $field => $value)
<td>@if(in_array($field, ['amount','paid','total','credit_amount'], true)){{ \App\Support\UiFormat::money($value) }} ₫
@elseif(in_array($field, ['quantity','minimum_stock','change'], true)){{ \App\Support\UiFormat::quantity($value) }}
@elseif($field === 'status'){{ \App\Support\UiFormat::status($value) }}
@elseif($field === 'direction'){{ ['receivable'=>'Phải thu','payable'=>'Phải trả'][$value] ?? $value }}
@elseif($field === 'method'){{ ['cash'=>'Tiền mặt','bank_transfer'=>'Chuyển khoản'][$value] ?? $value }}
@else{{ $value ?? '—' }}@endif</td>
@endforeach
@if($section === 'debts')<td>{{ \App\Support\UiFormat::money(bcsub((string) $row['amount'], (string) $row['paid'], 2)) }} ₫</td>@endif
</tr>@endforeach
</tbody></table></div>
@else<p class="text-secondary">Không có dữ liệu cho mục này trong kỳ và bộ lọc đã chọn.</p>@endif
@endforeach
<p class="small text-secondary">Số liệu được lưu tại thời điểm lập báo cáo, không tự thay đổi theo giao dịch phát sinh sau đó.</p>
@if($report->review_note)<p>{{ $report->review_note }}</p>@endif @if($report->status==='pending' && auth()->user()->hasPermission('reports.review'))<form method="post" action="{{ route('staff.reports.review',$report->id) }}">@csrf<label>Ghi chú<input class="form-control" name="note"></label><button class="btn btn-dark mt-2" name="decision" value="approved">Phê duyệt</button><button class="btn btn-outline-danger mt-2" name="decision" value="rejected">Yêu cầu đối soát</button></form>@endif @if($report->status==='approved')<a class="btn btn-outline-dark mt-2" href="{{ route('staff.reports.export',$report->id) }}">Tải Excel</a><a class="btn btn-outline-dark mt-2" href="{{ route('staff.reports.print',$report->id) }}">Xem bản in</a><a class="btn btn-outline-dark mt-2" href="{{ route('staff.reports.pdf',$report->id) }}">Tải PDF</a>@endif</div></details>@empty<p>Chưa có báo cáo. Chọn loại Kinh doanh, chọn kỳ rồi bấm Lập báo cáo để xem giá trị đơn hàng và số đã thu.</p>@endforelse
</div>
{{ $reports->links() }}</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action="{{ route('staff.reports.create') }}"]');
    if (!form) return;
    const period = form.elements.period_preset;
    period.addEventListener('change', () => {
        if (period.value === 'custom') return;
        const today = new Date();
        const year = today.getFullYear();
        const month = today.getMonth();
        const start = period.value === 'year' ? new Date(year, 0, 1)
            : period.value === 'quarter' ? new Date(year, Math.floor(month / 3) * 3, 1)
            : period.value === 'month' ? new Date(year, month, 1) : today;
        const end = period.value === 'year' ? new Date(year, 11, 31)
            : period.value === 'quarter' ? new Date(year, Math.floor(month / 3) * 3 + 3, 0)
            : period.value === 'month' ? new Date(year, month + 1, 0) : today;
        const display = (date) => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        form.elements.from_date.value = display(start);
        form.elements.to_date.value = display(end);
    });
    const reportType = form.elements.type;
    const updateFilters = () => {
        const inventory = reportType.value === 'inventory';
        for (const name of ['customer_id', 'staff_id']) {
            form.elements[name].disabled = inventory;
            if (inventory) form.elements[name].value = '';
        }
    };
    reportType.addEventListener('change', updateFilters);
    updateFilters();
    for (const field of form.querySelectorAll('input[type=date]')) {
        field.addEventListener('input', () => field.setCustomValidity(''));
    }
    form.addEventListener('submit', (event) => {
        if (form.elements.from_date.value > form.elements.to_date.value) {
            event.preventDefault();
            const field = form.elements.to_date;
            field.setCustomValidity('Ngày kết thúc phải từ ngày bắt đầu trở đi.');
            field.reportValidity();
        }
    });
});
</script>
@endsection
