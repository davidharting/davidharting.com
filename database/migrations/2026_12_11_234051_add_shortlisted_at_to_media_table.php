<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the nullable shortlisted_at timestamp; null means not on the shortlist.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->timestampTz('shortlisted_at')->nullable();
        });
    }

    /**
     * Drops shortlisted_at, losing every item's shortlist flag.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('shortlisted_at');
        });
    }
};
