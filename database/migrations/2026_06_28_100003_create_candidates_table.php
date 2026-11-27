<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('phone', 40)->nullable();
            $table->string('current_role', 150)->nullable();
            $table->string('linkedin', 250)->nullable();
            $table->string('resume', 300)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 120)->default('Brasil');
            $table->string('avatar', 300)->nullable();
            $table->enum('status', ['ativo', 'inativo', 'contratado'])->default('ativo');
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
