<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('triggers', function (Blueprint $table) {
        $table->id();

        $table->foreignId('automation_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('type');
        $table->string('provider')->nullable();

        $table->json('config')->nullable();

        $table->string('webhook_token')
            ->nullable()
            ->unique();

        $table->timestamp('last_fired_at')->nullable();

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('triggers');
    }
};
