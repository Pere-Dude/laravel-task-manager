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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', length: 20)->comment('draft | new | in_progress | review | done | cancelled');
            $table->string('priority', length: 20)->default('normal')->comment('low | normal | high | critical');
            $table->foreignId('author_id')->constrained('users');
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->date('due_date')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->foreignId('deleted_by_id')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['status', 'deleted_at']);
            $table->index(['assignee_id', 'deleted_at']);
            $table->index(['author_id', 'deleted_at']);
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
