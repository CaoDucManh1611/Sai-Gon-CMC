<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CommerceWorkflow;
use App\Support\UiFormat;
use Illuminate\Support\Facades\DB;
use Tests\RefreshDocumentDatabase;
use Tests\TestCase;

class NumericInputUiTest extends TestCase
{
    use RefreshDocumentDatabase;

    public function test_money_formats_whole_vnd_with_half_up_rounding_without_float_rounding(): void
    {
        $this->assertSame('5', UiFormat::money('4.50'));
        $this->assertSame('4', UiFormat::money('4.05'));
        $this->assertSame('4', UiFormat::money('4.00'));
        $this->assertSame('123.456.789.012.345.679', UiFormat::money('123456789012345678.90'));
        $this->assertSame('-1.235', UiFormat::money('-1234.56'));
    }

    public function test_fractional_bulk_line_amount_is_rounded_half_up_to_whole_vnd(): void
    {
        $this->assertSame('5', UiFormat::lineTotal('4500', '0.001'));
        $this->assertSame('4', UiFormat::lineTotal('4', '1.124'));
        $this->assertSame('5', UiFormat::lineTotal('4', '1.125'));
    }

    public function test_whole_vnd_is_displayed_in_product_cart_quote_and_ajax_totals(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $product = DB::table('products')->insertGetId(['code' => 'MONEY-UI', 'name' => 'Gạch', 'unit' => 'viên', 'price' => '5']);
        $this->get('/products/'.$product)->assertOk()->assertSee('5 ₫');
        $this->withSession(['cart' => [$product => 1]])->get('/cart')->assertOk()->assertSee('5 ₫');
        $this->postJson('/cart/update', ['product_id' => $product, 'quantity' => 1])
            ->assertOk()->assertJson(['lineTotal' => '5 ₫', 'total' => '5 ₫']);
        $quote = app(CommerceWorkflow::class)->requestQuote($customer->id, [$product => 1], 'Công trình');
        $this->actingAs($customer)->get('/my/quotes/'.$quote)->assertOk()->assertSee('5 ₫');
    }

    public function test_accounting_view_preserves_cents_when_subtracting_large_balances(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'accounting', 'status' => 'active']));
        $html = view('staff.accounting-overview', [
            'debts' => collect([(object) [
                'id' => 1, 'code' => 'CN-LARGE', 'direction' => 'payable', 'status' => 'open',
                'amount' => '1234567890123456.99', 'paid' => '0.50', 'due_on' => null,
            ]]),
            'orders' => collect(), 'invoices' => collect(), 'customerCredits' => collect(), 'creditUsed' => [],
            'dashboardCounts' => ['receivables_open' => 0, 'payables_open' => 1, 'invoices_pending' => 0, 'credits_open' => 0],
        ])->render();
        $this->assertStringContainsString('1.234.567.890.123.456 ₫', $html);
    }

    public function test_customer_quantity_forms_preserve_each_materials_precision(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'NUMERIC', 'name' => 'Kho']);
        $workflow = app(CommerceWorkflow::class);

        foreach (['m³' => '0.001', 'kg' => '0.001', 'viên' => '1'] as $unit => $step) {
            $product = DB::table('products')->insertGetId([
                'code' => 'NUMERIC-'.$unit, 'name' => 'Vật liệu '.$unit,
                'unit' => $unit, 'price' => 100, 'direct_purchase_allowed' => true,
            ]);
            $quantity = $step === '1' ? '4' : '0.5';
            $quote = $workflow->requestQuote($customer->id, [$product => $quantity], 'Công trình');
            $quoteItem = DB::table('quote_items')->where('quote_id', $quote)->value('id');
            $this->actingAs($customer);
            $html = $this->get('/my/quotes/'.$quote.'?edit=1')->assertOk()->getContent();
            $this->assertQuantityInput($html, 'quantities['.$quoteItem.']', $step, $step);

            $order = $workflow->placePickupOrder($customer->id, [$product => $quantity], $warehouse);
            $orderItem = DB::table('order_items')->where('order_id', $order)->value('id');
            $html = $this->get('/my/orders')->assertOk()->getContent();
            $this->assertQuantityInput($html, 'quantities['.$orderItem.']', $step, $step);
            DB::table('orders')->where('id', $order)->update(['status' => 'delivered']);
        }

        $html = $this->get('/my/orders')->assertOk()->getContent();
        $this->assertStringContainsString('data-quantity-step="0.001"', $html);
        $this->assertStringContainsString('data-quantity-step="1"', $html);
        $this->assertStringContainsString('data-unit-quantity', $html);
    }

    public function test_stocktake_selector_exposes_material_precision_and_allows_zero(): void
    {
        $staff = User::factory()->create(['role' => 'warehouse', 'status' => 'active']);
        DB::table('products')->insert(['code' => 'SAND-NUM', 'name' => 'Cát', 'unit' => 'm³', 'price' => 100]);
        $html = $this->actingAs($staff)->get('/staff/work/inventory?view=stocktakes')->assertOk()->getContent();
        $this->assertStringContainsString('data-quantity-step="0.001"', $html);
        $this->assertQuantityInput($html, 'quantity', '0', '0.001');
    }

    public function test_supplier_incident_and_return_collection_views_allow_bulk_fractions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $html = view('staff.supplier-incidents', [
            'purchases' => collect([(object) ['id' => 1, 'code' => 'PN-NUM', 'status' => 'approved']]),
            'purchaseItems' => [1 => collect([(object) [
                'id' => 1, 'product_name' => 'Cát', 'unit' => 'm³', 'quantity' => '4.5', 'received_quantity' => '0',
            ]])],
            'supplierIncidents' => collect(),
        ])->render();
        $this->assertStringContainsString('data-quantity-step="0.001"', $html);
        $this->assertQuantityInput($html, 'quantity', '0.001', '0.001');

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'RET-NUM', 'name' => 'Kho']);
        $product = DB::table('products')->insertGetId([
            'code' => 'RET-NUM', 'name' => 'Cát', 'unit' => 'm³', 'price' => 10, 'direct_purchase_allowed' => true,
        ]);
        $order = app(CommerceWorkflow::class)->placePickupOrder($customer->id, [$product => '4.5'], $warehouse);
        DB::table('returns')->insert([
            'code' => 'RET-NUM', 'order_id' => $order, 'product_id' => $product,
            'customer_id' => $customer->id, 'quantity' => '0.5', 'type' => 'return', 'reason' => 'Kiểm tra',
        ]);
        $html = $this->get('/staff/work/returns')->assertOk()->getContent();
        $this->assertQuantityInput($html, 'quantity', '0.001', '0.001');
    }

    private function assertQuantityInput(string $html, string $name, string $min, string $step): void
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);
        $input = $xpath->query('//input[@name="'.$name.'"]')->item(0);
        $this->assertNotNull($input, $name);
        $this->assertSame($min, $input->getAttribute('min'));
        $this->assertSame($step, $input->getAttribute('step'));
        $this->assertSame('1000000', $input->getAttribute('max'));
    }
}
