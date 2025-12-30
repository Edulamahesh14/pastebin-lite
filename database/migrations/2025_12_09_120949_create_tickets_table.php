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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // User who created the ticket
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Ticket fields
            $table->string('title');
            $table->text('description');

            // Status (open, in_progress, closed)
            $table->enum('status', ['open', 'in_progress', 'closed'])->default('open');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
