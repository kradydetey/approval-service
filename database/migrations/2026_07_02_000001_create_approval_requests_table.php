<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('workspace_id');
            $table->string('source_type');
            $table->string('source_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('reviewer_user_ids')->nullable();
            $table->string('status')->default('pending');
            $table->string('requested_by_user_id');
            $table->string('decision')->nullable();
            $table->text('decision_comment')->nullable();
            $table->text('decision_reason')->nullable();
            $table->string('decision_made_by_user_id')->nullable();
            $table->timestamp('decision_made_at')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
