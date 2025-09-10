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
        // Drop legacy columns if they still exist
        Schema::table('answers', function (Blueprint $table) {
            if (Schema::hasColumn('answers', 'attempt_id')) {
                $table->dropForeign(['attempt_id']);
                $table->dropColumn('attempt_id');
            }
        });

        // `response` is legacy; drop it entirely (recommended)
        if (Schema::hasColumn('answers', 'response')) {
            Schema::table('answers', function (Blueprint $table) {
                $table->dropColumn('response');
            });
        }

        // Make sure core columns are present & sane
        Schema::table('answers', function (Blueprint $table) {
            if (!Schema::hasColumn('answers', 'is_correct')) {
                $table->boolean('is_correct')->default(false)->after('text');
            } else {
                DB::statement("ALTER TABLE answers MODIFY is_correct TINYINT(1) NOT NULL DEFAULT 0");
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
        //
    }
};
