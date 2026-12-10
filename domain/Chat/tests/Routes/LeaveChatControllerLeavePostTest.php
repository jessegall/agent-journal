<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Domain\Chat\ChatDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A member leaves a group chat, with the payload the page records.
 */
#[TestsRoute('POST', 'chat.leave')]
final class LeaveChatControllerLeavePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Sam')->admitInboxMember('Sam');

        $group = $journal->run(new OpenInboxCommand([
            $journal->actorCalled('Owner'),
            $journal->actorCalled('Sam'),
        ], 'Design'))->get()->id;

        return RouteCall::recorded('chat-leave', ['01JPAGEREQUESTINBOX0000000' => $group])
            ->expects(RemoveInboxMembersCommand::class, ['inboxId' => $group, 'actors' => [$journal->actorCalled('Owner')]]);
    }
}
