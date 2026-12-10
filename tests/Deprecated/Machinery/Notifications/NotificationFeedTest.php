<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Notifications;

use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Notifications\Support\NotificationFeed;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Tests\Fixtures\Notifications\EveryRunTargetVisible;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The page of an already admitted scope carries the scope's exact unread count, version and replay cursor beside its
 * newest receipts.
 */
#[TestsMachinery(NotificationFeed::class)]
final class NotificationFeedTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_page_of_an_admitted_scope_counts_versions_and_lists_its_receipts(): void
    {
        $this->app->bind(RunNotificationTargetQuery::class, EveryRunTargetVisible::class);
        $this->journal->owner()->notifyRunOutcomes('Owner', 1, 3);
        $owner = $this->journal->actorCalled('Owner');
        $key = $this->app->make(NotificationScopeKeyFactory::class)->keyFor($owner);
        $scope = RecipientScopeResolver::of($key, $owner)->resolve()->get();

        $page = $this->app->make(NotificationFeed::class)->pageOf($scope);

        $this->assertSame(3, $page->unread);
        $this->assertCount(3, $page->items);
        $this->assertSame((string) $scope->fresh()->asResource()->mutationVersion, $page->version);
        $this->assertNotNull($page->changesCursor);
    }
}
