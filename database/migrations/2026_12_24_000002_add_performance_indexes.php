<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'attendance_date'], 'idx_student_att_school_status_date');
        });

        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'attendance_date'], 'idx_teacher_att_school_status_date');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'transaction_date'], 'idx_expenses_school_status_date');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['school_id', 'academic_year_id', 'status'], 'idx_invoices_school_year_status');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->index(['invoice_id', 'is_late_fee'], 'idx_invoice_items_inv_late');
        });

        Schema::table('billing_items', function (Blueprint $table) {
            $table->index(['school_id', 'name'], 'idx_billing_items_school_name');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'is_active'], 'idx_students_school_status_active');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'is_active'], 'idx_teachers_school_status_active');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropIndex('idx_student_att_school_status_date');
        });

        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->dropIndex('idx_teacher_att_school_status_date');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_school_status_date');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('idx_invoices_school_year_status');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropIndex('idx_invoice_items_inv_late');
        });

        Schema::table('billing_items', function (Blueprint $table) {
            $table->dropIndex('idx_billing_items_school_name');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_school_status_active');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropIndex('idx_teachers_school_status_active');
        });
    }
};
