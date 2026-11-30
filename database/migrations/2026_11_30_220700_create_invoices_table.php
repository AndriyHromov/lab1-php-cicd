<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:M — рахунок належить особовому рахунку.
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->date('issued_at');
            $table->date('due_date');
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status', 16)->default('pending');
            $table->timestamps();

            // Один рахунок на особовий рахунок за розрахунковий період.
            $table->unique(['account_id', 'period']);
            $table->index(['account_id', 'status']);
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
