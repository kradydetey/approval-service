<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_request_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('approval_request_id');
            $table->string('event_type');
            $table->string('actor_user_id');
            $table->string('workspace_id');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->foreign('approval_request_id')->references('id')->on('approval_requests')->cascadeOnDelete();
            $table->index(['workspace_id', 'approval_request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_request_events');
    }
};