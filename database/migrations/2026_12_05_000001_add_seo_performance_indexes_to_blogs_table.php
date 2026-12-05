<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        $existing = collect(DB::select('SHOW INDEX FROM `blogs`'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        Schema::table('blogs', function (Blueprint $table) use ($existing) {
            if (! in_array('blogs_published_feed_idx', $existing, true)) {
                $table->index(['is_published', 'published_at'], 'blogs_published_feed_idx');
            }
            if (! in_array('blogs_status_schedule_idx', $existing, true)) {
                $table->index(['status', 'scheduled_at'], 'blogs_status_schedule_idx');
            }
            if (! in_array('blogs_views_count_idx', $existing, true)) {
                $table->index(['views_count'], 'blogs_views_count_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('blogs')) {
            return;
        }

        $existing = collect(DB::select('SHOW INDEX FROM `blogs`'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        Schema::table('blogs', function (Blueprint $table) use ($existing) {
            if (in_array('blogs_published_feed_idx', $existing, true)) {
                $table->dropIndex('blogs_published_feed_idx');
            }
            if (in_array('blogs_status_schedule_idx', $existing, true)) {
                $table->dropIndex('blogs_status_schedule_idx');
            }
            if (in_array('blogs_views_count_idx', $existing, true)) {
                $table->dropIndex('blogs_views_count_idx');
            }
        });
    }
};
