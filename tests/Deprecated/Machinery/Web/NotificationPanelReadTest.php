<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Sharing\NotificationPanelRead;
use App\Deprecated\Http\Sharing\NotificationSnapshot;
use App\Deprecated\Notifications\Models\NotificationScope;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An inbox member gets the head of its own scope and never history or replay: both selected reads come back null
 * without being read.
 */
#[TestsMachinery(NotificationPanelRead::class)]
final class NotificationPanelReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_inbox_member_reads_no_history_or_replay_and_its_read_never_runs(): void
    {
        $this->journal->owner()->user('Member')->admitInboxMember('Member')->actAsInboxMember('Member');
        $wasRead = false;
        $read = function (NotificationScope $scope) use (&$wasRead): NotificationScope {
            $wasRead = true;

            return $scope;
        };

        $selected = $this->app->make(NotificationPanelRead::class)->selected($read, fn (mixed $page): mixed => $page);

        $this->assertNull($selected());
        $this->assertFalse($wasRead);
    }

    public function test_an_inbox_member_gets_the_head_of_its_scope(): void
    {
        $this->journal->owner()->user('Member')->admitInboxMember('Member');
        $this->journal->notifyRunOutcomes('Owner', 1, 2)->actAsInboxMember('Member');

        $head = $this->app->make(NotificationSnapshot::class)->head();

        $this->assertSame(0, $head->unread);
    }
}
