<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('income_types', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('requires_approval');
        });

        Schema::table('expense_types', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('requires_approval');
        });
    }

    public function down(): void
    {
        Schema::table('income_types', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('expense_types', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
