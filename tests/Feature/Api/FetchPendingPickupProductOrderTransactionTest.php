<?php

namespace Tests\Feature\Api;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FetchPendingPickupProductOrderTransactionTest extends TestCase
{
    public function test_it_combines_customer_and_ibo_pending_pickup_transactions(): void
    {
        $this->createTables();
        DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', fn (...$parts) => implode('', $parts));

        DB::table('products')->insert(['id' => 2, 'quantity' => 1]);
        DB::table('mark_up_product')->insert(['id' => 1, 'product_id' => 2, 'business_type' => 'RETAIL']);
        DB::table('customer')->insert(['id' => 1, 'first_name' => 'Pickup', 'last_name' => 'Customer', 'store_name' => 'Store']);
        DB::table('customer_type')->insert(['id' => 1, 'customer_type' => 'Retail']);
        DB::table('users')->insert(['id' => 46, 'name' => 'Branch Requester']);
        DB::table('shop')->insert(['id' => 1, 'shop_name' => 'Physical Shop', 'shop_type_id' => 1]);
        DB::table('payment_term')->insert(['id' => 1, 'payment_term' => 'Cash', 'status' => 1]);
        DB::table('payment_type_po')->insert([
            'id' => 1,
            'payment_term_id' => 1,
            'account_name' => 'Cash',
            'account_description' => 'Cash payment',
            'status' => 1,
        ]);
        DB::table('payment_type_po')->insert([
            'id' => 2,
            'account_name' => 'Online',
            'status' => 1,
        ]);

        $this->insertTransaction(1, 1, 0, 100);
        $this->insertTransaction(2, 0, 0, 200);
        $this->insertTransaction(3, 1, 1, 300);
        $this->insertTransaction(4, 0, 0, 400);

        foreach ([1, 2, 3, 4] as $transactionId) {
            DB::table('shop_order')->insert([
                'shop_transaction_id' => $transactionId,
                'mark_up_product_id' => $transactionId === 1 ? null : 1,
                'product_id' => 2,
                'shop_order_quantity' => $transactionId,
                'status' => $transactionId === 4 ? 'CANCELLED' : 'ACTIVE',
            ]);
            DB::table('mode_of_payment')->insert([
                'payment_type_id' => 1,
                'amount' => $transactionId * 100,
                'is_paid' => 1,
                'shop_order_transaction_id' => $transactionId,
            ]);
            DB::table('mode_of_payment')->insert([
                'payment_type_id' => 2,
                'amount' => $transactionId * 10,
                'is_paid' => 1,
                'shop_order_transaction_id' => $transactionId,
            ]);
        }

        $response = $this->postJson('/api/shopOrderTransaction/fetchCombinedPendingPickupProductOrderTransactionV2/2');

        $response->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonPath('total_count', 2)
            ->assertJsonPath('total_price', 300)
            ->assertJsonPath('total_cash', 300)
            ->assertJsonPath('total_online', 30)
            ->assertJsonPath('payment.0.total_amount', 300)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 2)
            ->assertJsonPath('data.0.type', 0)
            ->assertJsonPath('data.0.order_type', 'CUSTOMER')
            ->assertJsonPath('data.0.requestor_name', 'Pickup Customer')
            ->assertJsonPath('data.0.customer_type', 'Retail')
            ->assertJsonCount(1, 'data.0.mode_of_payment')
            ->assertJsonPath('data.0.mode_of_payment.0.amount', 20)
            ->assertJsonPath('data.1.id', 1)
            ->assertJsonPath('data.1.type', 1)
            ->assertJsonPath('data.1.order_type', 'IBO')
            ->assertJsonCount(1, 'data.1.mode_of_payment')
            ->assertJsonPath('data.1.mode_of_payment.0.amount', 10)
            ->assertJsonPath('data.0.shop_type_id', 1)
            ->assertJsonPath('data.1.branch_id', 1)
            ->assertJsonPath('data.1.branch_name', 'Physical Shop')
            ->assertJsonPath('data.1.branch_requestor_name', 'Branch Requester')
            ->assertJsonPath('data.1.customer_type', 'IBO');
    }

    private function insertTransaction(int $id, int $type, int $isPickup, int $totalPrice): void
    {
        DB::table('shop_order_transaction')->insert([
            'id' => $id,
            'shop_id' => 1,
            'shop_order_transaction_total_quantity' => 1,
            'shop_order_transaction_total_price' => $totalPrice,
            'profit' => 10,
            'total_cash' => $totalPrice,
            'total_online' => 0,
            'requestor' => $id === 1 ? 46 : 1,
            'checker' => 1,
            'status' => 0,
            'type' => $type,
            'customer_type_id' => $id === 1 ? 0 : 1,
            'rider_name' => '',
            'is_pickup' => $isPickup,
            'date' => '2026-12-03',
        ]);
    }

    private function createTables(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->integer('quantity');
        });
        Schema::create('mark_up_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('business_type');
        });
        Schema::create('customer', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('store_name');
        });
        Schema::create('customer_type', function (Blueprint $table) {
            $table->id();
            $table->string('customer_type');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('shop', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name');
            $table->integer('shop_type_id');
        });
        Schema::create('shop_order_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->integer('shop_order_transaction_total_quantity');
            $table->decimal('shop_order_transaction_total_price', 12, 2);
            $table->decimal('profit', 12, 2);
            $table->decimal('total_cash', 12, 2);
            $table->decimal('total_online', 12, 2);
            $table->unsignedBigInteger('requestor');
            $table->unsignedBigInteger('checker');
            $table->integer('status');
            $table->integer('type');
            $table->unsignedBigInteger('customer_type_id');
            $table->string('rider_name');
            $table->integer('is_pickup');
            $table->date('date');
            $table->timestamps();
        });
        Schema::create('shop_order', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_transaction_id');
            $table->unsignedBigInteger('mark_up_product_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->integer('shop_order_quantity');
            $table->string('status')->default('ACTIVE');
        });
        Schema::create('mode_of_payment', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_type_id');
            $table->decimal('amount', 12, 2);
            $table->integer('is_paid');
            $table->unsignedBigInteger('shop_order_transaction_id');
            $table->timestamps();
        });
        Schema::create('bank', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name')->nullable();
            $table->integer('status')->nullable();
            $table->timestamps();
        });
        Schema::create('payment_term', function (Blueprint $table) {
            $table->id();
            $table->string('payment_term');
            $table->integer('status');
            $table->timestamps();
        });
        Schema::create('payment_type_po', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_term_id')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_name');
            $table->string('account_description')->nullable();
            $table->date('due_date')->nullable();
            $table->integer('buffer_days')->nullable();
            $table->decimal('credit_limit', 12, 2)->nullable();
            $table->integer('statement_date')->nullable();
            $table->decimal('total_balance_due', 12, 2)->nullable();
            $table->decimal('balance', 12, 2)->nullable();
            $table->integer('status');
            $table->integer('is_supplier')->nullable();
            $table->integer('is_customer')->nullable();
            $table->timestamps();
        });
    }
}
