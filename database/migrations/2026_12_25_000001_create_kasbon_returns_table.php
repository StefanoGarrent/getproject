<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kasbon_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasbon_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('amount');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kasbon_returns');
    }
};
