<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_connections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('client')
                ->default('claude_desktop');

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->unique(
                ['user_id', 'client'],
                'mcp_connections_user_client_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_connections');
    }
};
