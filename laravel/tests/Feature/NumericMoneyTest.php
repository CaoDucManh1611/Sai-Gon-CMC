<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CommerceWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\RefreshDocumentDatabase as RefreshDatabase;
use Tests\TestCase;

class NumericMoneyTest extends TestCase
{
    use RefreshDatabase;

    public static function invalidMoney(): array
    {
        return [['-1'], ['4.5'], ['4.50'], ['4.501'], ['1e2'], ['4,5'], ['NaN'], ['INF']];
    }

    private function debt(): array
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $accountant = User::factory()->create(['role' => 'accounting', 'status' => 'active']);
        $debt = DB::table('debts')->insertGetId([
            'code' => 'CN-NUMERIC', 'direction' => 'receivable', 'customer_id' => $customer->id,
            'amount' => '10.00', 'paid' => '0.00', 'status' => 'open',
        ]);

        return [$customer, $accountant, $debt];
    }

    public function test_cash_requires_whole_vnd_and_retries_integer_amount_safely(): void
    {
        [, $accountant, $debt] = $this->debt();
        $this->actingAs($accountant)->post(route('staff.payments.record', $debt), [
            'amount' => '4.5', 'method' => 'cash', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
        $payload = ['amount' => '4', 'method' => 'cash', 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($accountant)->post(route('staff.payments.record', $debt), $payload)->assertSessionHasNoErrors();
        $this->post(route('staff.payments.record', $debt), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(0, bccomp((string) DB::table('debts')->find($debt)->paid, '4', 0));
        $this->assertSame(0, bccomp((string) DB::table('payment_allocations')->sum('amount'), '4', 0));
        $payload['amount'] = '7';
        $payload['idempotency_key'] = (string) Str::uuid();
        $this->post(route('staff.payments.record', $debt), $payload)->assertSessionHasErrors();
        $this->assertDatabaseCount('payments', 1);
    }

    #[DataProvider('invalidMoney')]
    public function test_cash_rejects_invalid_decimal_without_writes(string $amount): void
    {
        [, $accountant, $debt] = $this->debt();
        $this->actingAs($accountant)->post(route('staff.payments.record', $debt), [
            'amount' => $amount, 'method' => 'cash', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors();
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(0, bccomp((string) DB::table('debts')->find($debt)->paid, '0', 2));
    }

    #[DataProvider('invalidMoney')]
    public function test_quote_price_rejects_invalid_decimal_without_partial_update(string $price): void
    {
        [$customer, $sales] = $this->debt();
        $product = DB::table('products')->insertGetId(['code' => 'NUM-P', 'name' => 'Cát', 'unit' => 'm³', 'price' => '4.50']);
        $workflow = app(CommerceWorkflow::class);
        $quote = $workflow->requestQuote($customer->id, [$product => '4.5'], 'Công trình');
        $item = DB::table('quote_items')->where('quote_id', $quote)->first();
        try {
            $workflow->sendQuote($quote, $sales->id, [$item->id => $price], now()->addDay()->toDateString());
        $this->fail('Đơn giá phải là số nguyên VND không âm.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('quotes', ['id' => $quote, 'status' => 'requested']);
            $this->assertSame(0, bccomp((string) DB::table('quote_items')->find($item->id)->unit_price, '4.50', 2));
        }
    }

    public function test_fractional_quantity_with_integer_vnd_price_produces_rounded_whole_vnd_total(): void
    {
        [$customer, $sales] = $this->debt();
        $product = DB::table('products')->insertGetId(['code' => 'NUM-P', 'name' => 'Cát', 'unit' => 'm³', 'price' => '4']);
        $workflow = app(CommerceWorkflow::class);
        $quote = $workflow->requestQuote($customer->id, [$product => '4.5'], 'Công trình');
        $item = DB::table('quote_items')->where('quote_id', $quote)->first();
        $workflow->sendQuote($quote, $sales->id, [$item->id => '4'], now()->addDay()->toDateString());
        $this->assertSame(0, bccomp((string) DB::table('quotes')->find($quote)->total, '18', 0));
        $this->assertSame('18', bcadd((string) DB::table('quote_items')->find($item->id)->line_total, '0', 0));
    }

    #[DataProvider('invalidMoney')]
    public function test_contract_deposit_rejects_invalid_decimal_before_writing(string $deposit): void
    {
        [$customer, $sales] = $this->debt();
        $order = DB::table('orders')->insertGetId([
            'code' => 'DH-NUMERIC', 'customer_id' => $customer->id, 'total' => '10.00',
            'status' => 'awaiting_contract', 'requires_contract' => true, 'delivery_address' => 'Công trình',
        ]);
        try {
            app(CommerceWorkflow::class)->createContract($order, $sales->id, $deposit, 'Thanh toán', 'Giao tại công trình');
            $this->fail('Tiền cọc phải là số nguyên VND không âm.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('contracts', 0);
        }
    }

    #[DataProvider('invalidMoney')]
    public function test_catalog_price_and_credit_limit_reject_invalid_money(string $amount): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $customerId = DB::table('customers')->insertGetId(['user_id' => $customer->id, 'code' => 'KH-NUMERIC', 'credit_limit' => '10.00']);
        $category = DB::table('categories')->insertGetId(['code' => 'NUM-C', 'name' => 'Vật tư']);
        $this->actingAs($admin)->post(route('management.products.propose'), [
            'code' => 'NUM-P', 'name' => 'Cát', 'category_id' => $category,
            'unit' => 'm³', 'price' => $amount, 'active' => 1,
        ])->assertSessionHasErrors('price');
        $this->assertDatabaseCount('catalog_changes', 0);
        $this->post(route('management.customers.credit-limit', $customerId), ['credit_limit' => $amount])->assertSessionHasErrors('credit_limit');
        $this->assertSame(0, bccomp((string) DB::table('customers')->find($customerId)->credit_limit, '10.00', 2));
    }

    public function test_vietqr_rejects_fractional_vnd_without_creating_a_request(): void
    {
        [, $accountant, $debt] = $this->debt();
        $account = DB::table('bank_accounts')->insertGetId([
            'bank_bin' => '970415', 'bank_name' => 'Bank', 'account_no' => '123456789',
            'account_name' => 'CMC', 'active' => true, 'created_by' => $accountant->id, 'updated_by' => $accountant->id,
        ]);
        $this->actingAs($accountant)->post(route('staff.vietqr.create'), [
            'debt_id' => $debt, 'bank_account_id' => $account, 'amount' => '4.5',
        ])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('vietqr_requests', 0);
        $this->assertDatabaseCount('payments', 0);
    }
}
