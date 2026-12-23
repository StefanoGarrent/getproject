<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('reg_no', 100)->unique();
            $table->string('po_no', 100);
            $table->date('letter_date')->nullable();
            $table->string('name', 200);
            $table->string('client', 200)->nullable();
            $table->foreignId('pic_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('value')->default(0);
            $table->unsignedBigInteger('kasbon_limit')->default(0);
            $table->date('start_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('kasbons', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('holder_name');
            $table->unsignedBigInteger('amount');
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('kasbon_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('item', 200);
            $table->decimal('qty', 12, 2);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('total');
            $table->string('supplier', 200)->nullable();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('kasbon_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('category', 30);
            $table->string('description', 500);
            $table->unsignedBigInteger('amount');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('service', 200);
            $table->string('vendor', 200)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status', 10)->default('belum');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['services', 'expenses', 'purchases', 'kasbons', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
