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
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('country', 5)->index();               // 'es', 'de', 'fr'...
            $table->string('region', 10)->default('all')->index(); // 'all', 'es-ct', 'de-bw'...
            $table->string('city', 50)->default('all')->index();   // 'all', 'barcelona', 'munich'...
            $table->date('date');
            $table->unsignedSmallInteger('year')->index();
            $table->string('name', 100);

            $table->unique(['country', 'region', 'city', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
