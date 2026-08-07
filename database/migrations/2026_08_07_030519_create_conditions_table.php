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
    Schema::create('conditions', function (Blueprint $table) {
        $table->id();

        $table->foreignId('automation_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('field');
        $table->string('operator');
        $table->text('value')->nullable();

        $table->unsignedInteger('position')->default(0);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conditions');
    }
};
