<?php

namespace Tests\Feature\Api;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExpenseTransactionDetailsTest extends TestCase
{
    public function test_edit_details_include_the_expense_classification_ids(): void
    {
        $this->createTables();

        DB::table('chart_of_accounts')->insert(['id' => 6, 'chart_of_account_name' => 'EXPENSES']);
        DB::table('expenses_type_v2')->insert([
            'id' => 61, 'chart_of_account_id' => 6, 'expense_type' => 'Operating Expense',
        ]);
        DB::table('expenses_category_v2')->insert([
            'id' => 25, 'expense_type_id' => 61, 'expense_category_name' => 'Pantry Equipment',
        ]);
        DB::table('expenses_v2')->insert([
            'id' => 2, 'expense_category_id' => 25, 'expense_name' => 'Kitchen Sink', 'is_hidden' => 0,
        ]);
        DB::table('users')->insert([
            ['id' => 10, 'name' => 'Jelyn Canete'],
            ['id' => 11, 'name' => 'Approver'],
        ]);
        DB::table('expenses_transaction')->insert([
            'id' => 2024,
            'expense_id' => 2,
            'shop_id' => 5,
            'user_id' => 10,
            'approver_id' => 11,
            'approval_status' => 'APPROVED',
            'payment_type_po_id' => 0,
            'amount' => 1000,
            'details' => null,
            'expense_date' => '2026-12-21',
            'status' => 0,
            'is_received' => 1,
        ]);

        $this->getJson('/api/expenseTransaction/fetchExpenseTransactionById/2024')
            ->assertOk()
            ->assertJsonPath('id', 2024)
            ->assertJsonPath('expense_id', 2)
            ->assertJsonPath('expense_category_id', 25)
            ->assertJsonPath('expense_type_id', 61)
            ->assertJsonPath('user_id', 10)
            ->assertJsonPath('expense_name', 'Kitchen Sink');
    }

    private function createTables(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('chart_of_account_name');
        });
        Schema::create('expenses_type_v2', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chart_of_account_id');
            $table->string('expense_type');
        });
        Schema::create('expenses_category_v2', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expense_type_id');
            $table->string('expense_category_name');
        });
        Schema::create('expenses_v2', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expense_category_id');
            $table->string('expense_name');
            $table->unsignedTinyInteger('is_hidden')->default(0);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('payment_term', function (Blueprint $table) {
            $table->id();
            $table->string('payment_term')->nullable();
        });
        Schema::create('bank', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name')->nullable();
        });
        Schema::create('payment_type_po', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_term_id')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_description')->nullable();
            $table->string('account_number')->nullable();
        });
        Schema::create('expenses_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('expense_id');
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('approver_id');
            $table->string('approval_status');
            $table->unsignedBigInteger('payment_type_po_id')->default(0);
            $table->decimal('amount', 14, 2);
            $table->text('details')->nullable();
            $table->date('expense_date');
            $table->integer('status');
            $table->integer('is_received');
        });
    }
}
