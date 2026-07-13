<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->string('client_name');
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('status')->default('pending'); // draft, pending, paid, overdue
            $t->string('terms')->nullable();           // Net 15 / Net 30 / ...
            $t->date('issue_date')->nullable();
            $t->date('due_date')->nullable();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_invoices');
    }
};
