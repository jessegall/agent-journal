<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Notifications;

use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Notifications\Support\NotificationChangeFeed;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Tests\Fixtures\Notifications\EveryRunTargetVisible;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The changes of an admitted scope after its own cursor read in the scope; a cursor of another scope is invalid.
 */
#[TestsMachinery(NotificationChangeFeed::class)]
final class NotificationChangeFeedTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_changes_after_the_scope_cursor_are_the_receipts_sent_since(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 1);
        $scope = $this->scopeOf('Owner');
        $cursor = NotificationChangeFeed::cursorAt($scope);
        $this->journal->notifyRunOutcomes('Owner', 2, 3);

        $changes = $this->app->make(NotificationChangeFeed::class)->sinceInScope($scope->fresh(), $cursor);

        $this->assertFalse($changes->isReset);
        $this->assertCount(2, $changes->changes);
        $this->assertSame(3, $changes->unread);
    }

    public function test_a_cursor_of_another_scope_is_invalid(): void
    {
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 1)->user('Member')->admitInboxMember('Member');
        $this->journal->notifyRunOutcomes('Member', 2, 2);
        $foreignCursor = NotificationChangeFeed::cursorAt($this->scopeOf('Member'));

        $this->expectException(NotificationCursorInvalid::class);

        $this->app->make(NotificationChangeFeed::class)->sinceInScope($this->scopeOf('Owner'), $foreignCursor);
    }

    private function scopeOf(string $name): NotificationScope
    {
        $actor = $this->journal->actorCalled($name);
        $key = $this->app->make(NotificationScopeKeyFactory::class)->keyFor($actor);

        return RecipientScopeResolver::of($key, $actor)->resolve()->get();
    }
}
