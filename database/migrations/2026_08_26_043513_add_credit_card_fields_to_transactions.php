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
            $table->foreignId('credit_card_id')->nullable()->constrained('credit_cards')->onDelete('cascade');
            $table->integer('installments')->default(1);
            $table->integer('installment_number')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['credit_card_id']);
            $table->dropColumn(['credit_card_id', 'installments', 'installment_number']);
        });
    }
};
