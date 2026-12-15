<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('school_id')
                ->after('id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->enum('role', ['teacher', 'principal'])
                ->after('password')
                ->default('teacher');

            $table->index(['school_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['school_id', 'role']);
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn('role');
        });
    }
};
