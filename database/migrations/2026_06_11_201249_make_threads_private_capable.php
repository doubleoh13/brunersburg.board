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
        Schema::table('threads', function (Blueprint $table) {
            // Private threads live off any board, so a board is no longer required.
            $table->foreignId('category_id')->nullable()->change();
            $table->string('visibility')->default('public')->after('category_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('threads', function (Blueprint $table) {
            $table->dropColumn('visibility');
            $table->foreignId('category_id')->nullable(false)->change();
        });
    }
};
