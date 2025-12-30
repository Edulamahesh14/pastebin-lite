<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pastes', function (Blueprint $table) {
            $table->uuid('id')->primary();     // matches Model (UUID)
            $table->longText('content');       // from controller validation
            $table->timestamp('expires_at')->nullable();
            $table->integer('remaining_views')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pastes');
    }
};
