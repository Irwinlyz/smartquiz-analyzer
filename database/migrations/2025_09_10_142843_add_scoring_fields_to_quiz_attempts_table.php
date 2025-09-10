<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->unsignedInteger('auto_score')->default(0);
            $table->unsignedInteger('manual_score')->default(0);
            $table->unsignedInteger('max_score')->default(0);

            // pending_review = has short answers waiting for teacher
            // graded = fully graded
            $table->enum('status', ['submitted','pending_review','graded'])->default('submitted');

            // when teacher publishes results
            $table->timestamp('released_at')->nullable();

            // already referenced by your controller:
            if (!Schema::hasColumn('quiz_attempts','graded_at')) {
                $table->timestamp('graded_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn([
                'auto_score','manual_score','max_score','status','released_at','graded_at'
            ]);
        });
    }
};
