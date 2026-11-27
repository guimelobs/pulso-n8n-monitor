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
        Schema::create('executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('n8n_execution_id');
            $table->string('status', 20);
            $table->string('mode', 30)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->index();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->string('error_node')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['workflow_id', 'n8n_execution_id']);
            $table->index(['status', 'finished_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('executions');
    }
};
