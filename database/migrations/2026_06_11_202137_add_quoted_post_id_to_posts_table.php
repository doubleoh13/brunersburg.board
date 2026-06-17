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
        Schema::table('posts', function (Blueprint $table) {
            // The earlier post this one quotes; null out the link if it is deleted,
            // the quoting reply (and its own visibility) stands on its own.
            $table->foreignId('quoted_post_id')->nullable()->after('thread_id')
                ->constrained('posts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quoted_post_id');
        });
    }
};
