<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->enum('seniority', ['jr', 'pl', 'sr', 'esp'])->default('pl');
            $table->enum('status', ['aberta', 'pausada', 'fechada'])->default('aberta');
            $table->decimal('salary_min', 10, 2)->nullable();
            $table->decimal('salary_max', 10, 2)->nullable();
            $table->unsignedSmallInteger('openings')->default(1);
            $table->text('description')->nullable();
            $table->string('location', 150)->nullable();
            $table->boolean('remote')->default(false);
            $table->dateTime('closed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};
