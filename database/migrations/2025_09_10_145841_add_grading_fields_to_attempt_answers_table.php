<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('attempt_answers', function (Blueprint $table) {
            if (!Schema::hasColumn('attempt_answers','student_answer')) {
                $table->text('student_answer')->nullable();
            }
            if (!Schema::hasColumn('attempt_answers','is_correct')) {
                $table->boolean('is_correct')->default(false);
            }
            if (!Schema::hasColumn('attempt_answers','needs_grading')) {
                $table->boolean('needs_grading')->default(false);
            }
            if (!Schema::hasColumn('attempt_answers','awarded')) {
                $table->decimal('awarded', 8, 2)->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('attempt_answers', function (Blueprint $table) {
            $table->dropColumn(['student_answer','is_correct','needs_grading','awarded']);
        });
    }
};
