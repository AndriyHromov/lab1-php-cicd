<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Проміжна таблиця зв'язку M:M «особовий рахунок — тариф».
        Schema::create('account_tariff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Запобігання дублюванню однакових зв'язків.
            $table->unique(['account_id', 'tariff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_tariff');
    }
};
