<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decision_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('correction_request_id')->constrained('correction_requests')->cascadeOnDelete();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('decided_by')->constrained('users')->cascadeOnDelete();
            $table->enum('old_status', ['Present', 'Absent', 'Late']);
            $table->enum('proposed_status', ['Present', 'Absent', 'Late']);
            $table->enum('final_status', ['Present', 'Absent', 'Late']);
            $table->enum('decision', ['Approved', 'Rejected']);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique('correction_request_id', 'decision_logs_correction_request_unique');
            $table->index(['school_id', 'created_at']);
            $table->index(['school_id', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_logs');
    }
};
