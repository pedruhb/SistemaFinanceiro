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
        Schema::create('credit_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('family_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('name');
            $table->decimal('limit', 10, 2);
            $table->integer('closing_day');
            $table->integer('due_day');
            $table->string('color')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('family_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_cards');
    }
};
