<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 32)->unique();
            // Зв'язок 1:M — споживач має багато особових рахунків.
            $table->foreignId('consumer_id')->constrained()->cascadeOnDelete();
            // Зв'язок 1:M — постачальник обслуговує багато рахунків.
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('address');
            $table->string('status', 16)->default('active');
            $table->decimal('balance', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['consumer_id', 'status']);
            $table->index(['provider_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
