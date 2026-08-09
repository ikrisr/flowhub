<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('execution_steps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('execution_id')
                ->constrained('executions')
                ->cascadeOnDelete();

            $table->foreignId('action_id')
                ->nullable()
                ->constrained('actions')
                ->nullOnDelete();

            $table->unsignedInteger('order')->default(0);

            $table->string('status')->default('pending');

            $table->json('input')->nullable();
            $table->json('output')->nullable();

            $table->text('error')->nullable();

            $table->unsignedInteger('attempts')->default(1);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->timestamps();

            $table->index(['execution_id', 'order']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('execution_steps');
    }
};
