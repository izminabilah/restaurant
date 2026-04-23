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
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10);
            $table->string('url');
            $table->string('ip_address', 45);
            $table->jsonb('headers');
            $table->jsonb('request_body')->nullable();
            $table->jsonb('response_body')->nullable();
            $table->integer('status_code');
            $table->string('user_agent')->nullable();
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->float('response_time');
            $table->timestamps();

            $table->index('method');
            $table->index('status_code');
            $table->index('ip_address');
            $table->index('user_id');
            $table->index('created_at');
            $table->index('response_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
