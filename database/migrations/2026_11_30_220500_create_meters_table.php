<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meters', function (Blueprint $table): void {
            $table->id();
            // Зв'язок 1:M — рахунок містить багато лічильників.
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('serial_number', 32)->unique();
            $table->string('type', 32);
            $table->date('installed_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['account_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meters');
    }
};
