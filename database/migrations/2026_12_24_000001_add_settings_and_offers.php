<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->text('value')->nullable();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('offer_path')->nullable()->after('notes');
            $table->string('offer_name')->nullable()->after('offer_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn(['offer_path', 'offer_name']));
    }
};
