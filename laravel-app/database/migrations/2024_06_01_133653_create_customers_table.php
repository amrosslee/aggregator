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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('gender', ['M', 'F'])->default('M');
            $table->foreignId('prefered_language_id')->nullable()->constrained('languages')->cascadeOnDelete();
            $table->foreignId('prefered_country_id')->nullable()->constrained('countries')->cascadeOnDelete();
            $table->foreignId('prefered_currency')->nullable()->constrained('currencies')->cascadeOnDelete();
            $table->string('phone_code', 5)->nullable();
            $table->string('phone_number', 20)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
