<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Marketing ──
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('channel')->nullable();
            $t->decimal('budget', 15, 2)->default(0);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('status')->default('active');
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── After Sales ──
        Schema::create('aftersales_customers', function (Blueprint $t) {
            $t->id();
            $t->string('client_name');
            $t->string('product')->nullable();
            $t->string('type')->nullable();
            $t->decimal('mrr', 15, 2)->default(0);
            $t->unsignedTinyInteger('nps')->nullable();
            $t->date('customer_since')->nullable();
            $t->string('status')->default('active');
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── Support ──
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->string('subject');
            $t->string('priority')->default('Medium');
            $t->string('client')->nullable();
            $t->text('description')->nullable();
            $t->string('status')->default('open');
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── Operations (Inventory) ──
        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->string('category')->nullable();
            $t->integer('stock')->default(0);
            $t->integer('reorder_at')->default(0);
            $t->decimal('price', 15, 2)->default(0);
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── Documents ──
        Schema::create('document_files', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('folder')->nullable();
            $t->string('visibility')->default('Private');
            $t->string('type')->nullable();
            $t->string('size')->nullable();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── Meetings ──
        Schema::create('meetings', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->date('date')->nullable();
            $t->string('time')->nullable();
            $t->unsignedInteger('duration')->default(30);
            $t->string('type')->nullable();
            $t->string('status')->default('scheduled');
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // ── Training (Courses) ──
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('category')->nullable();
            $t->string('duration')->nullable();
            $t->decimal('rating', 3, 1)->default(0);
            $t->unsignedTinyInteger('progress')->default(0);
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['courses', 'meetings', 'document_files', 'inventory_items', 'support_tickets', 'aftersales_customers', 'campaigns'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
