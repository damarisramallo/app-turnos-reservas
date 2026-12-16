<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('establishment_id')
                ->constrained()
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('name');
            $table->string('name_normalized');
            $table->text('address');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['establishment_id', 'name_normalized']);
            $table->index(['establishment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};
