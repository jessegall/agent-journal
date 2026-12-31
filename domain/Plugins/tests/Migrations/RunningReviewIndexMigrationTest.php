<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Migrations;

use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\HookDatabase;

#[TestSubject('domain/Plugins/database/migrations/2028_01_01_100000_index_running_reviews_by_creation.php')]
final class RunningReviewIndexMigrationTest extends PluginPageTestCase
{
    use SeedsReviews;

    public function test_install_and_upgrade_keep_existing_reviews_and_their_index(): void
    {
        $this->useReviewableRun();
        $this->allowReviews();
        $review = $this->startedReview();
        $columns = ['state', 'created_at'];
        $path = 'domain/Plugins/database/migrations/2028_01_01_100000_index_running_reviews_by_creation.php';
        $migration = require base_path($path);

        $this->assertTrue(Schema::hasIndex('plugin_reviews', $columns));
        DB::commit();

        try {
            $migration->down();
            $migration->up();
        } finally {
            HookDatabase::invalidateMigrationDigest(DB::connection());
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }

        $this->assertTrue(Schema::hasIndex('plugin_reviews', $columns));
        $this->assertSame(ReviewStatus::Running, $this->storedReview($review->id)->state);
    }
}
