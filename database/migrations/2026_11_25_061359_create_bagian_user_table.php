<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bagian_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bagian_id')
                ->constrained('bagian')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('peran_tim')->nullable();

            $table->timestamps();

            $table->unique(['bagian_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bagian_user');
    }
};