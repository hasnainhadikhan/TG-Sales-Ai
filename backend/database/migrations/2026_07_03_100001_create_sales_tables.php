<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_teams', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('region')->nullable();
            $t->unsignedBigInteger('manager_id')->nullable();
            $t->decimal('target', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('sales_persons', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->unsignedBigInteger('team_id')->nullable()->index();
            $t->string('role')->nullable();
            $t->decimal('quota', 15, 2)->default(0);
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('sales_quotes', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('client_name')->nullable();
            $t->unsignedBigInteger('client_id')->nullable()->index();
            $t->unsignedBigInteger('person_id')->nullable()->index();
            $t->enum('stage', ['Discovery', 'Qualified', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost'])->default('Discovery');
            $t->decimal('value', 15, 2)->default(0);
            $t->unsignedInteger('probability')->default(0);
            $t->date('expected_close')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('sales_activities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('person_id')->nullable()->index();
            $t->unsignedBigInteger('quote_id')->nullable()->index();
            $t->enum('type', ['call', 'email', 'meeting', 'demo', 'follow_up'])->default('call');
            $t->string('subject')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('activity_date')->nullable();
            $t->string('outcome')->nullable();
            $t->timestamps();
        });

        Schema::create('crm_records', function (Blueprint $t) {
            $t->id();
            $t->string('company')->nullable();
            $t->string('contact_name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('source')->nullable();
            $t->string('status')->default('new');
            $t->unsignedBigInteger('owner_id')->nullable()->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('person_id')->nullable()->index();
            $t->unsignedBigInteger('quote_id')->nullable()->index();
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('rate', 8, 2)->default(0);
            $t->enum('status', ['pending', 'approved', 'paid'])->default('pending');
            $t->string('period')->nullable();
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('company')->nullable();
            $t->text('message')->nullable();
            $t->enum('status', ['new', 'contacted', 'qualified', 'closed'])->default('new');
            $t->unsignedBigInteger('assigned_to')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('costings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('quote_id')->nullable()->index();
            $t->string('line_item');
            $t->string('category')->nullable();
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->unsignedInteger('qty')->default(1);
            $t->decimal('total', 15, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['costings', 'inquiries', 'commissions', 'crm_records', 'sales_activities', 'sales_quotes', 'sales_persons', 'sales_teams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
