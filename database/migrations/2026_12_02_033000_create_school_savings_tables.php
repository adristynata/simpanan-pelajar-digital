<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('grade_level', 20)->nullable();
            $table->string('academic_year', 20)->default('2026/2027');
            $table->timestamps();

            $table->unique(['tenant_id', 'name', 'academic_year']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('nis', 32);
            $table->string('full_name', 150);
            $table->text('nisn')->nullable();
            $table->text('phone')->nullable();
            $table->text('parent_name')->nullable();
            $table->text('parent_phone')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['tenant_id', 'nis']);
            $table->index(['tenant_id', 'school_class_id']);
        });

        Schema::create('savings_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
            $table->string('account_number', 32)->unique();
            $table->decimal('balance', 15, 2)->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->string('last_deposit_week', 10)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'balance']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('savings_account_id')->constrained('savings_accounts')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('reference_number', 40)->unique();
            $table->string('idempotency_key', 80)->nullable();
            $table->enum('type', ['deposit', 'withdrawal'])->index();
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_before', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamp('transacted_at')->useCurrent()->index();
            $table->timestamps();

            $table->unique(['tenant_id', 'idempotency_key']);
            $table->index(['tenant_id', 'student_id', 'transacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('savings_accounts');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_classes');
    }
};
