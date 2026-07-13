<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strategy_goals', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->enum('priority', ['Low', 'Medium', 'High', 'Critical'])->default('Medium');
            $t->date('target_date')->nullable();
            $t->string('target_value')->nullable();
            $t->unsignedTinyInteger('progress')->default(0);
            $t->enum('status', ['on-track', 'at-risk', 'behind'])->default('on-track');
            $t->string('team')->nullable();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });

        // Vision & mission / Core values / Objectives / OKRs / KPIs / SOPs content
        Schema::create('strategy_items', function (Blueprint $t) {
            $t->id();
            $t->string('module');   // e.g. "Vision & mission"
            $t->string('label');    // e.g. "Vision"
            $t->text('content');
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strategy_items');
        Schema::dropIfExists('strategy_goals');
    }
};
