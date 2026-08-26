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
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['user_id', 'transaction_date']);
            $table->index(['family_id', 'transaction_date']);
            $table->index('type');
            $table->index('category');
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->index(['family_id', 'category']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->index('family_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'transaction_date']);
            $table->dropIndex(['family_id', 'transaction_date']);
            $table->dropIndex(['type']);
            $table->dropIndex(['category']);
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->dropIndex(['family_id', 'category']);
        });

        Schema::table('goals', function (Blueprint $table) {
            $table->dropIndex(['family_id']);
        });
    }
};
