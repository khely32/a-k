<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The bell feed is derived from branch activity (transfers / stock levels), so
 * there are no notification rows to delete. "Clear all" therefore records a
 * per-user watermark: everything in that user's feed at or before this moment
 * is hidden, and only genuinely newer activity surfaces again. The watermark
 * lives on the user row so it survives session expiry and page reloads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'notifications_cleared_at')) {
                $table->timestamp('notifications_cleared_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'notifications_cleared_at')) {
                $table->dropColumn('notifications_cleared_at');
            }
        });
    }
};
