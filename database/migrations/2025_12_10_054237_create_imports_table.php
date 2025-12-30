<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('imports', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // who initiated
        $table->string('filename');
        $table->string('status')->default('pending'); // pending, processing, completed, failed
        $table->integer('total')->default(0);
        $table->integer('success_count')->default(0);
        $table->integer('failed_count')->default(0);
        $table->json('errors')->nullable(); // array of error messages or failed rows
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};
