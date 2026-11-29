<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CommerceWorkflow;
use App\Services\FulfillmentWorkflow;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\RefreshDocumentDatabase as RefreshDatabase;
use Tests\TestCase;

class AuditFindingsTest extends TestCase
{
    use RefreshDatabase;

    public static function exchangeQuantities(): array
    {
        return [
            'fractional kilograms' => ['kg', '4.5'],
            'fractional cubic metres' => ['m³', '4.5'],
            'whole pieces' => ['viên', '5'],
        ];
    }

    #[DataProvider('exchangeQuantities')]
    public function test_exchange_cannot_consume_stock_reserved_for_a_confirmed_pickup_order(string $unit, string $quantity): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        DB::table('customers')->insert(['user_id' => $customer->id, 'code' => 'KH-AUDIT', 'credit_limit' => 0]);
        $sales = User::factory()->create(['role' => 'sales', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'warehouse', 'status' => 'active']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'K-AUDIT', 'name' => 'Kho']);
        $product = DB::table('products')->insertGetId([
            'code' => 'G-AUDIT', 'name' => 'Vật liệu', 'unit' => $unit, 'price' => 10,
            'direct_purchase_allowed' => true,
        ]);
        DB::table('inventory')->insert(['warehouse_id' => $warehouse, 'product_id' => $product, 'quantity' => 10]);
        $commerce = app(CommerceWorkflow::class);
        $pickup = $commerce->placePickupOrder($customer->id, [$product => 10], $warehouse);
        $commerce->reviewOrder($pickup, $sales->id, true);
        $this->assertDatabaseHas('orders', ['id' => $pickup, 'status' => 'awaiting_payment']);

        $oldOrder = DB::table('orders')->insertGetId([
            'code' => 'DH-OLD-AUDIT', 'customer_id' => $customer->id, 'status' => 'delivered',
            'total' => bcmul($quantity, '10', 2), 'paid' => bcmul($quantity, '10', 2), 'delivery_address' => 'Công trình',
            'requires_contract' => false, 'fulfillment_method' => 'delivery',
        ]);
        DB::table('order_items')->insert([
            'order_id' => $oldOrder, 'product_id' => $product, 'quantity' => $quantity,
            'unit_price' => 10, 'line_total' => bcmul($quantity, '10', 2),
        ]);
        $return = DB::table('returns')->insertGetId([
            'code' => 'DT-AUDIT', 'order_id' => $oldOrder, 'customer_id' => $customer->id,
            'product_id' => $product, 'quantity' => $quantity, 'type' => 'exchange',
            'status' => 'inspected', 'condition' => 'damaged', 'reason' => 'Vỡ',
            'replacement_warehouse_id' => $warehouse, 'processed_by' => $staff->id,
        ]);

        $response = $this->actingAs($staff)->post('/staff/returns/'.$return.'/exchange', [
            'warehouse_id' => $warehouse, 'carrier_name' => 'Giao nhận',
            'vehicle' => 'Xe tải', 'route_note' => 'Công trình',
        ]);
        $response->assertSessionHasErrors('workflow');

        $this->assertEquals(10, DB::table('inventory')->where('warehouse_id', $warehouse)->where('product_id', $product)->value('quantity'));
        $this->assertDatabaseHas('returns', ['id' => $return, 'status' => 'inspected']);
        $this->assertDatabaseMissing('shipments', ['return_id' => $return]);
        $this->assertDatabaseMissing('stock_documents', ['order_id' => $oldOrder, 'type' => 'exchange_issue']);
        $this->get('/staff/work/returns')->assertOk();

        $supplier = DB::table('suppliers')->insertGetId(['code' => 'N-AUDIT', 'name' => 'NCC']);
        $purchase = app(FulfillmentWorkflow::class)->requestExchangeRestock(
            $return, $supplier, $staff->id, '10'
        );
        $restock = DB::table('purchase_items')->where('purchase_order_id', $purchase)->first();
        $this->assertSame(0, bccomp($quantity, (string) $restock->quantity, 3));
        $this->assertDatabaseHas('returns', ['id' => $return, 'restock_purchase_order_id' => $purchase]);

        DB::table('inventory')->where('warehouse_id', $warehouse)->where('product_id', $product)
            ->update(['quantity' => bcadd('10', $quantity, 3)]);
        $this->post('/staff/returns/'.$return.'/exchange', [
            'warehouse_id' => $warehouse, 'carrier_name' => 'Giao nhận',
            'vehicle' => 'Xe tải', 'route_note' => 'Công trình',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(10, DB::table('inventory')->where('warehouse_id', $warehouse)->where('product_id', $product)->value('quantity'));
        $this->assertDatabaseHas('returns', ['id' => $return, 'status' => 'replacement_shipping']);
        $this->assertDatabaseHas('shipments', ['return_id' => $return, 'status' => 'planned']);
        $documentId = DB::table('stock_documents')->where('order_id', $oldOrder)->where('type', 'exchange_issue')->value('id');
        $this->assertSame(0, bccomp($quantity, (string) DB::table('stock_document_items')->where('stock_document_id', $documentId)->value('quantity'), 3));
        $this->assertSame(0, bccomp('-'.$quantity, (string) DB::table('stock_movements')->where('stock_document_id', $documentId)->value('change'), 3));
    }

    public static function approvalHistoryRoles(): array
    {
        return [['manager'], ['admin']];
    }

    #[DataProvider('approvalHistoryRoles')]
    public function test_disabled_reviewer_with_an_existing_session_cannot_read_approval_history(string $role): void
    {
        $manager = User::factory()->create(['role' => $role, 'status' => 'active']);
        $this->actingAs($manager)->get('/staff/approval-history')->assertOk();

        DB::table('users')->where('id', $manager->id)->update(['status' => 'disabled']);
        $manager->refresh();

        $this->get('/staff/approval-history')->assertForbidden();
    }
}
