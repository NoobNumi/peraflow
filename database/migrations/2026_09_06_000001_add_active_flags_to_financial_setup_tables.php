<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('income_sources', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('is_variable');
        });

        Schema::table('recurring_expenses', function (Blueprint $table) {
            $table->string('description')->nullable()->after('name');
            $table->boolean('is_active')->default(true)->after('is_variable');
        });

        Schema::table('spending_plans', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('frequency');
        });

        Schema::table('savings_goals', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('monthly_contribution');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('income_sources', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('recurring_expenses', function (Blueprint $table) {
            $table->dropColumn(['description', 'is_active']);
        });

        Schema::table('spending_plans', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('savings_goals', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
