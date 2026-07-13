<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code')->nullable();
            $t->unsignedBigInteger('head_id')->nullable()->index();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('designations', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->string('level')->nullable();
            $t->decimal('min_salary', 15, 2)->default(0);
            $t->decimal('max_salary', 15, 2)->default(0);
            $t->text('job_description')->nullable();
            $t->timestamps();
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name')->nullable();
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->unsignedBigInteger('designation_id')->nullable()->index();
            $t->unsignedBigInteger('manager_id')->nullable()->index();
            $t->date('hire_date')->nullable();
            $t->enum('status', ['active', 'on_leave', 'terminated'])->default('active');
            $t->enum('employment_type', ['full_time', 'part_time', 'contract'])->default('full_time');
            $t->decimal('base_salary', 15, 2)->default(0);
            $t->json('skills')->nullable();
            $t->timestamps();
        });

        Schema::create('salaries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->decimal('amount', 15, 2);
            $t->date('effective_date');
            $t->enum('type', ['base', 'raise', 'bonus'])->default('base');
            $t->string('reason')->nullable();
            $t->timestamps();
        });

        Schema::create('timesheets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->date('date');
            $t->decimal('hours', 6, 2)->default(0);
            $t->string('task')->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->string('reject_reason')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->enum('type', ['annual', 'sick', 'unpaid', 'maternity', 'other'])->default('annual');
            $t->date('start_date');
            $t->date('end_date');
            $t->decimal('days', 5, 1)->default(1);
            $t->string('reason')->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('vacancies', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->unsignedBigInteger('designation_id')->nullable()->index();
            $t->unsignedInteger('headcount')->default(1);
            $t->enum('status', ['open', 'on_hold', 'closed'])->default('open');
            $t->text('description')->nullable();
            $t->date('posted_date')->nullable();
            $t->timestamps();
        });

        Schema::create('applicants', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('vacancy_id')->index();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('resume_path')->nullable();
            $t->enum('stage', ['applied', 'screening', 'interview', 'offer', 'hired', 'rejected'])->default('applied');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('performance_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedBigInteger('reviewer_id')->nullable()->index();
            $t->string('period')->nullable();
            $t->unsignedTinyInteger('rating')->default(3);
            $t->text('strengths')->nullable();
            $t->text('improvements')->nullable();
            $t->text('goals')->nullable();
            $t->string('status')->default('draft');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['performance_reviews', 'applicants', 'vacancies', 'leaves', 'timesheets', 'salaries', 'employees', 'designations', 'departments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
