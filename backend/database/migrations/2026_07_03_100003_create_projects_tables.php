<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('company')->nullable();
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->string('portal_password')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('estimates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('client_id')->nullable()->index();
            $t->string('title');
            $t->enum('status', ['draft', 'sent', 'approved', 'rejected'])->default('draft');
            $t->decimal('total', 15, 2)->default(0);
            $t->date('valid_until')->nullable();
            $t->json('line_items')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedBigInteger('client_id')->nullable()->index();
            $t->unsignedBigInteger('estimate_id')->nullable()->index();
            $t->enum('status', ['planning', 'active', 'on_hold', 'completed', 'cancelled'])->default('planning');
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->decimal('budget', 15, 2)->default(0);
            $t->unsignedInteger('progress')->default(0);
            $t->unsignedBigInteger('manager_id')->nullable()->index();
            $t->string('clickup_list_id')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->unsignedBigInteger('parent_id')->nullable()->index();
            $t->string('name');
            $t->unsignedBigInteger('assignee_id')->nullable()->index();
            $t->enum('status', ['todo', 'in_progress', 'review', 'done'])->default('todo');
            $t->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $t->date('start_date')->nullable();
            $t->date('due_date')->nullable();
            $t->unsignedInteger('progress')->default(0);
            $t->unsignedInteger('order')->default(0);
            $t->decimal('estimated_hours', 8, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('deliverables', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->string('name');
            $t->text('description')->nullable();
            $t->date('due_date')->nullable();
            $t->enum('status', ['pending', 'submitted', 'approved'])->default('pending');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('project_invoices', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->string('number')->unique();
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('tax', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->enum('status', ['draft', 'sent', 'partial', 'paid', 'overdue'])->default('draft');
            $t->date('issue_date')->nullable();
            $t->date('due_date')->nullable();
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('invoice_id')->index();
            $t->decimal('amount', 15, 2);
            $t->string('method')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->string('reference')->nullable();
            $t->timestamps();
        });

        Schema::create('project_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->string('name');
            $t->string('file_path');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->timestamps();
        });

        Schema::create('project_meetings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->string('title');
            $t->dateTime('meeting_date')->nullable();
            $t->json('attendees')->nullable();
            $t->text('agenda')->nullable();
            $t->text('minutes')->nullable();
            $t->json('action_items')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['project_meetings', 'project_documents', 'invoice_payments', 'project_invoices', 'deliverables', 'tasks', 'projects', 'estimates', 'clients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
