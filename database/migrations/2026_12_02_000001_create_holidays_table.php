<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('holidays.database.connection') ?: parent::getConnection();
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(config('holidays.database.table', 'holidays'), function (Blueprint $table) {
            $table->id();
            $table->string('country', 5)->index();                  // 'es', 'de', 'fr'...
            $table->string('region', 10)->default('all')->index();  // 'all', 'es-ct', 'de-bw'...
            $table->string('city', 50)->default('all')->index();    // 'all', 'barcelona', 'munich'...
            $table->date('date');
            $table->unsignedSmallInteger('year')->index();
            $table->string('code', 100)->nullable();                 // 'new_year', 'la_merce'...
            $table->string('name', 150);                             // Texto en el idioma del export
            $table->boolean('moved')->default(false);                // Trasladado por una yearException
            $table->boolean('custom_name')->default(false);          // false = el nombre se traduce por code al leer

            $table->unique(['country', 'region', 'city', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('holidays.database.table', 'holidays'));
    }
};
