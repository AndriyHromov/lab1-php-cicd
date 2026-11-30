<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:M — лічильник фіксує багато показників.
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->decimal('value', 12, 3);
            $table->date('reading_date');
            $table->string('period', 7);
            $table->string('source', 16)->default('consumer');
            $table->timestamps();

            // Один показник на лічильник за розрахунковий період.
            $table->unique(['meter_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
