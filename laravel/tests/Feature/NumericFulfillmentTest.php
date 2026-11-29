<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FulfillmentWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\RefreshDocumentDatabase as RefreshDatabase;
use Tests\TestCase;

class NumericFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public static function invalidQuantities(): array
    {
        $cases = [];
        foreach (['stocktake', 'purchase', 'receipt', 'incident', 'return', 'collect'] as $operation) {
            foreach ([['viên', '4.5'], ['kg', '-1'], ['kg', '1e2'], ['kg', '4.5001'], ['kg', '1000000.001']] as [$unit, $quantity]) {
                $cases[$operation.' '.$unit.' '.$quantity] = [$operation, $unit, $quantity];
            }
            if ($operation !== 'stocktake') {
                $cases[$operation.' zero'] = [$operation, 'kg', '0'];
            }
        }

        return $cases;
    }

    #[DataProvider('invalidQuantities')]
    public function test_invalid_quantities_are_validation_errors_and_leave_no_partial_writes(string $operation, string $unit, string $quantity): void
    {
        [$staff, $manager, $warehouse, $supplier, $product, $order] = $this->fixture($unit);
        $workflow = app(FulfillmentWorkflow::class);
        $purchase = $workflow->createPurchaseOrder($supplier, $warehouse, $staff->id, [['product_id' => $product, 'quantity' => '100', 'unit_price' => '5']]);
        $workflow->approvePurchaseOrder($purchase, $manager->id);
        $line = DB::table('purchase_items')->where('purchase_order_id', $purchase)->value('id');
        $return = DB::table('returns')->insertGetId([
            'code' => 'DT-NUM', 'order_id' => $order, 'customer_id' => $staff->id, 'product_id' => $product,
            'quantity' => '4.5', 'type' => 'return', 'status' => 'requested', 'reason' => 'Hỏng',
        ]);
        $before = $this->snapshot();

        try {
            match ($operation) {
                'stocktake' => $workflow->proposeStocktake($warehouse, $product, $staff->id, $quantity, 'Kiểm kê'),
                'purchase' => $workflow->createPurchaseOrder($supplier, $warehouse, $staff->id, [
                    ['product_id' => $product, 'quantity' => '1', 'unit_price' => '5'],
                    ['product_id' => $product, 'quantity' => $quantity, 'unit_price' => '5'],
                ]),
                'receipt' => $workflow->receivePurchaseOrder($purchase, $staff->id, [$line => $quantity]),
                'incident' => $workflow->reportSupplierIncident($purchase, $line, $staff->id, 'shortage', $quantity, 'Giao thiếu'),
                'return' => $workflow->requestReturn($order, $staff->id, $product, $quantity, 'Hỏng'),
                'collect' => $workflow->collectReturn($return, $staff->id, 'Khách', $quantity, 'Biên bản'),
            };
            $this->fail('Invalid quantity must raise a validation error.');
        } catch (ValidationException) {
            $this->assertEquals($before, $this->snapshot());
        }
    }

    public static function fractionalUnits(): array
    {
        return [['kg'], ['m³']];
    }

    #[DataProvider('fractionalUnits')]
    public function test_fractional_quantities_and_integer_vnd_price_are_preserved(string $unit): void
    {
        [$staff, $manager, $warehouse, $supplier, $product, $order] = $this->fixture($unit);
        $workflow = app(FulfillmentWorkflow::class);
        $purchase = $workflow->createPurchaseOrder($supplier, $warehouse, $staff->id, [['product_id' => $product, 'quantity' => '9', 'unit_price' => '5']]);
        $workflow->approvePurchaseOrder($purchase, $manager->id);
        $line = DB::table('purchase_items')->where('purchase_order_id', $purchase)->value('id');
        $workflow->receivePurchaseOrder($purchase, $staff->id, [$line => '4.5']);
        $this->assertSame(0, bccomp('14.5', (string) DB::table('inventory')->value('quantity'), 3));
        $this->assertSame(0, bccomp('23', (string) DB::table('debts')->where('purchase_order_id', $purchase)->value('amount'), 0));
        $this->assertSame(0, bccomp('5', (string) DB::table('purchase_items')->where('id', $line)->value('unit_price'), 0));
        $workflow->reportSupplierIncident($purchase, $line, $staff->id, 'shortage', '4.5', 'Thiếu');
        $stocktake = $workflow->proposeStocktake($warehouse, $product, $staff->id, '4.5', 'Kiểm kê');
        $workflow->reviewStocktake($stocktake, $manager->id, true);
        $this->assertSame(0, bccomp('4.5', (string) DB::table('inventory')->value('quantity'), 3));
        $return = $workflow->requestReturn($order, $staff->id, $product, '4.5', 'Hỏng');
        $workflow->collectReturn($return, $staff->id, 'Khách', '4.5', 'Biên bản');
        $this->assertDatabaseHas('returns', ['id' => $return, 'status' => 'collected', 'collected_quantity' => '4.5']);
    }

    public static function invalidPrices(): array
    {
        return [['-1'], ['1e2'], ['4.5'], ['4.501']];
    }

    #[DataProvider('invalidPrices')]
    public function test_invalid_purchase_price_rolls_back_all_lines(string $price): void
    {
        [$staff, , $warehouse, $supplier, $product] = $this->fixture('kg');
        $before = $this->snapshot();
        try {
            app(FulfillmentWorkflow::class)->createPurchaseOrder($supplier, $warehouse, $staff->id, [
                ['product_id' => $product, 'quantity' => '1', 'unit_price' => '5'],
                ['product_id' => $product, 'quantity' => '1', 'unit_price' => $price],
            ]);
            $this->fail('Invalid price must raise a validation error.');
        } catch (ValidationException) {
            $this->assertEquals($before, $this->snapshot());
        }
    }

    public function test_zero_stocktake_and_zero_receipt_line_with_another_received_line_are_valid(): void
    {
        [$staff, $manager, $warehouse, $supplier, $product] = $this->fixture('viên');
        $workflow = app(FulfillmentWorkflow::class);
        $stocktake = $workflow->proposeStocktake($warehouse, $product, $staff->id, '0', 'Không còn hàng');
        $workflow->reviewStocktake($stocktake, $manager->id, true);
        $this->assertEquals(0, DB::table('inventory')->value('quantity'));
        $other = DB::table('products')->insertGetId(['code' => 'NUM-2', 'name' => 'Vật liệu khác', 'unit' => 'viên', 'price' => 10]);
        $purchase = $workflow->createPurchaseOrder($supplier, $warehouse, $staff->id, [
            ['product_id' => $product, 'quantity' => '1', 'unit_price' => '0'],
            ['product_id' => $other, 'quantity' => '1', 'unit_price' => '5'],
        ]);
        $workflow->approvePurchaseOrder($purchase, $manager->id);
        $lines = DB::table('purchase_items')->where('purchase_order_id', $purchase)->orderBy('id')->get();
        $workflow->receivePurchaseOrder($purchase, $staff->id, [$lines[0]->id => '0', $lines[1]->id => '1']);
        $this->assertEquals(0, DB::table('purchase_items')->where('id', $lines[0]->id)->value('received_quantity'));
        $this->assertEquals(1, DB::table('purchase_items')->where('id', $lines[1]->id)->value('received_quantity'));
        $this->assertSame(0, bccomp('5', (string) DB::table('debts')->where('purchase_order_id', $purchase)->value('amount'), 0));
    }

    public function test_partial_bulk_receipts_total_the_same_whole_vnd_as_the_purchase_line(): void
    {
        [$staff, $manager, $warehouse, $supplier, $product] = $this->fixture('kg');
        $workflow = app(FulfillmentWorkflow::class);
        $purchase = $workflow->createPurchaseOrder($supplier, $warehouse, $staff->id, [
            ['product_id' => $product, 'quantity' => '0.002', 'unit_price' => '4500'],
        ]);
        $workflow->approvePurchaseOrder($purchase, $manager->id);
        $line = DB::table('purchase_items')->where('purchase_order_id', $purchase)->value('id');
        $workflow->receivePurchaseOrder($purchase, $staff->id, [$line => '0.001']);
        $workflow->receivePurchaseOrder($purchase, $staff->id, [$line => '0.001']);
        $this->assertSame(0, bccomp('9', (string) DB::table('purchase_orders')->find($purchase)->total, 0));
        $this->assertSame(0, bccomp('9', (string) DB::table('debts')->where('purchase_order_id', $purchase)->sum('amount'), 0));
    }

    public function test_partial_bulk_returns_never_credit_more_than_the_original_whole_vnd_line(): void
    {
        [$staff, , $warehouse, , $product, $order] = $this->fixture('kg');
        DB::table('order_items')->where('order_id', $order)->update([
            'quantity' => '0.002', 'unit_price' => '4500', 'line_total' => '9',
        ]);
        $workflow = app(FulfillmentWorkflow::class);
        foreach ([1, 2] as $part) {
            $return = $workflow->requestReturn($order, $staff->id, $product, '0.001', 'Trả một phần');
            $workflow->collectReturn($return, $staff->id, 'Khách', '0.001', 'Thu hồi');
            $workflow->inspectReturn($return, $warehouse, $staff->id, true, 'Kiểm tra');
        }
        $this->assertSame(0, bccomp('9', (string) DB::table('returns')->where('order_id', $order)->sum('credit_amount'), 0));
    }

    private function fixture(string $unit): array
    {
        $staff = User::factory()->create(['role' => 'warehouse', 'status' => 'active']);
        $manager = User::factory()->create(['role' => 'manager', 'status' => 'active']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'K-NUM', 'name' => 'Kho']);
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'N-NUM', 'name' => 'Nhà cung cấp']);
        $product = DB::table('products')->insertGetId(['code' => 'P-NUM', 'name' => 'Vật liệu', 'unit' => $unit, 'price' => 10]);
        DB::table('inventory')->insert(['warehouse_id' => $warehouse, 'product_id' => $product, 'quantity' => 10]);
        $order = DB::table('orders')->insertGetId([
            'code' => 'DH-NUM', 'customer_id' => $staff->id, 'status' => 'delivered', 'total' => 1000,
            'paid' => 1000, 'delivery_address' => 'Công trình', 'requires_contract' => false,
        ]);
        DB::table('order_items')->insert(['order_id' => $order, 'product_id' => $product, 'quantity' => 100, 'unit_price' => 10, 'line_total' => 1000]);

        return [$staff, $manager, $warehouse, $supplier, $product, $order];
    }

    private function snapshot(): array
    {
        $snapshot = [];
        foreach (['purchase_orders', 'purchase_items', 'stock_documents', 'stock_document_items', 'stock_movements', 'inventory', 'debts', 'supplier_incidents', 'returns'] as $table) {
            $snapshot[$table] = DB::table($table)->orderBy('id')->get()->toArray();
        }

        return $snapshot;
    }
}
