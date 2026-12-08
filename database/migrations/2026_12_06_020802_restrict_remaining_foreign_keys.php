<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign('audit_logs_actor_id_foreign');
            $table->dropForeign('audit_logs_tenant_id_foreign');
            $table->foreign('actor_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
        });

        Schema::table('savings_accounts', function (Blueprint $table) {
            $table->dropForeign('savings_accounts_student_id_foreign');
            $table->dropForeign('savings_accounts_tenant_id_foreign');
            $table->foreign('student_id')->references('id')->on('students')->restrictOnDelete();
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign('students_tenant_id_foreign');
            $table->dropForeign('students_user_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropForeign('school_classes_tenant_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_tenant_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign('audit_logs_actor_id_foreign');
            $table->dropForeign('audit_logs_tenant_id_foreign');
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });

        Schema::table('savings_accounts', function (Blueprint $table) {
            $table->dropForeign('savings_accounts_student_id_foreign');
            $table->dropForeign('savings_accounts_tenant_id_foreign');
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign('students_tenant_id_foreign');
            $table->dropForeign('students_user_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropForeign('school_classes_tenant_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_tenant_id_foreign');
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });
    }
};