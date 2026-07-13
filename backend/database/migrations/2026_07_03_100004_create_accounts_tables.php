<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->enum('type', ['asset', 'liability', 'equity', 'income', 'expense']);
            $t->unsignedBigInteger('parent_id')->nullable()->index();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->string('tax_id')->nullable();
            $t->string('payment_terms')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('bills', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('vendor_id')->index();
            $t->string('number')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('tax', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->enum('status', ['draft', 'unpaid', 'partial', 'paid', 'overdue'])->default('unpaid');
            $t->date('issue_date')->nullable();
            $t->date('due_date')->nullable();
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->json('line_items')->nullable();
            $t->timestamps();
        });

        Schema::create('bill_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bill_id')->index();
            $t->decimal('amount', 15, 2);
            $t->string('method')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->string('reference')->nullable();
            $t->timestamps();
        });

        Schema::create('cost_centers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code')->nullable();
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->decimal('budget', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->nullable()->index();
            $t->string('category')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('description')->nullable();
            $t->date('expense_date')->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->string('receipt_path')->nullable();
            $t->unsignedBigInteger('cost_center_id')->nullable()->index();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('fixed_costs', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->enum('frequency', ['monthly', 'quarterly', 'yearly'])->default('monthly');
            $t->unsignedBigInteger('cost_center_id')->nullable()->index();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cost_center_id')->nullable()->index();
            $t->unsignedBigInteger('account_id')->nullable()->index();
            $t->string('period')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['budgets', 'fixed_costs', 'expenses', 'cost_centers', 'bill_payments', 'bills', 'vendors', 'chart_of_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
