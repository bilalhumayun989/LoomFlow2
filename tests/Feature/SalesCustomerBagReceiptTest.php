<?php

namespace Tests\Feature;

use App\Models\BagTransaction;
use App\Models\Customer;
use App\Models\SalesContract;
use App\Models\User;
use App\Models\YarnQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCustomerBagReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_contract_navigation_opens_the_buyer_contract_form(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($user)->get(route('sales.contracts', [
            'mode' => 'operator',
            'form' => 'contract',
        ]));

        $response->assertOk()
            ->assertSee('data-sales-form-tab="contract" role="tab" aria-controls="sales-contract-entry" aria-selected="true"', false)
            ->assertSee('data-sales-form-panel="contract"', false)
            ->assertDontSee('data-sales-form-panel="contract" hidden', false)
            ->assertSee(route('sales.contracts', ['form' => 'contract']), false);
    }

    public function test_customer_bag_form_lists_only_eligible_contracts_and_their_customer(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        YarnQuality::create(['name' => '40/1 Cotton']);

        $eligibleContract = $this->createCustomerContract(
            'CONV-CUSTOMER-1',
            'Contract Customer',
            'customer',
            2,
            3,
        );
        $this->createCustomerContract(
            'CONV-FACTORY-1',
            'Factory Supply Customer',
            'factory',
            2,
            3,
        );
        $this->createCustomerContract(
            'CONV-NO-BAGS',
            'No Bag Requirement Customer',
            'customer',
            0,
            0,
        );

        $response = $this->actingAs($user)->get(route('sales.index', [
            'mode' => 'operator',
            'form' => 'customer-bags',
        ]));

        $response->assertOk()
            ->assertSee('data-sales-form-tab="customer-bags" role="tab" aria-controls="customer-bag-receipt-entry" aria-selected="true"', false)
            ->assertSee('data-sales-form-panel="customer-bags"', false)
            ->assertDontSee('data-sales-form-panel="customer-bags" hidden', false)
            ->assertSee('value="'.$eligibleContract->id.'" data-customer-name="Contract Customer"', false)
            ->assertSee('data-required-bags="5.00"', false)
            ->assertSee('data-remaining-bags="5.00"', false)
            ->assertSee('data-reference-no="CONV-CUSTOMER-1-BAG-01"', false)
            ->assertDontSee('data-customer-name="Factory Supply Customer"', false)
            ->assertDontSee('data-customer-name="No Bag Requirement Customer"', false);
    }

    public function test_sales_operator_dashboard_shows_customer_bags_with_ctrl_8(): void
    {
        $user = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($user)->get(route('sales.index', ['mode' => 'operator']));

        $response->assertOk()
            ->assertSee('data-sales-form-tab="customer-bags" role="tab" aria-controls="customer-bag-receipt-entry" aria-selected="false"', false)
            ->assertSee('Customer Bag Receipt <kbd class="ml-1 text-[10px]">Ctrl+8</kbd>', false)
            ->assertSee('data-sales-form-panel="customer-bags"', false);
    }

    public function test_customer_bag_receipt_is_recorded_for_the_selected_contract(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        YarnQuality::create(['name' => '40/1 Cotton']);
        $contract = $this->createCustomerContract('CONV-RECEIPT-1', 'Receipt Customer', 'customer', 2, 3);

        $response = $this->actingAs($user)->post(route('bags.customer-receipts.store'), [
            'operation_form' => 'customer_bag_receipt',
            'sales_contract_id' => $contract->id,
            'reference_no' => 'CONV-RECEIPT-1-BAG-01',
            'quality' => '40/1 Cotton',
            'quantity_bags' => '2.50',
            'cones_per_bag' => 80,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('sales.contracts', [
            'mode' => 'operator',
            'form' => 'customer-bags',
        ]));

        $this->assertDatabaseHas('bag_transactions', [
            'transaction_type' => 'customer_sizing_receipt',
            'sales_contract_id' => $contract->id,
            'owner_type' => 'customer',
            'quantity_bags' => '2.50',
            'source' => 'Receipt Customer',
            'party_name' => 'Receipt Customer',
            'reference_no' => 'CONV-RECEIPT-1-BAG-01',
        ]);

        $receipt = BagTransaction::query()->where('sales_contract_id', $contract->id)->firstOrFail();
        $this->assertSame(113.398, (float) $receipt->net_weight_kg);
    }

    public function test_customer_bag_receipt_cannot_exceed_the_contract_requirement(): void
    {
        $user = User::factory()->create(['role' => 'operator']);
        YarnQuality::create(['name' => '40/1 Cotton']);
        $contract = $this->createCustomerContract('CONV-RECEIPT-2', 'Receipt Customer', 'customer', 2, 3);
        $receiptForm = route('sales.contracts', [
            'mode' => 'operator',
            'form' => 'customer-bags',
        ]);

        $response = $this->actingAs($user)
            ->from($receiptForm)
            ->post(route('bags.customer-receipts.store'), [
                'operation_form' => 'customer_bag_receipt',
                'sales_contract_id' => $contract->id,
                'reference_no' => 'CONV-RECEIPT-2-BAG-01',
                'quality' => '40/1 Cotton',
                'quantity_bags' => '5.01',
                'cones_per_bag' => 80,
                'transaction_date' => now()->toDateString(),
            ]);

        $response->assertRedirect($receiptForm)
            ->assertSessionHasErrors('quantity_bags');

        $this->assertDatabaseMissing('bag_transactions', [
            'sales_contract_id' => $contract->id,
            'transaction_type' => 'customer_sizing_receipt',
        ]);
    }

    private function createCustomerContract(
        string $contractNumber,
        string $customerName,
        string $yarnSupply,
        float $warpBags,
        float $weftBags,
    ): SalesContract {
        $customer = Customer::create([
            'name' => $customerName,
            'status' => 'active',
        ]);

        return SalesContract::create([
            'contract_no' => $contractNumber,
            'buyer_name' => $customerName,
            'customer_id' => $customer->id,
            'fabric_quality' => 'Test Grey',
            'total_meters' => 100,
            'rate_per_meter' => 1,
            'total_amount' => 100,
            'remaining_meters' => 100,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'contract_type' => 'Conversion',
            'yarn_supply' => $yarnSupply,
            'party_contract_no' => $contractNumber,
            'warp_bags' => $warpBags,
            'weft_bags' => $weftBags,
        ]);
    }
}
