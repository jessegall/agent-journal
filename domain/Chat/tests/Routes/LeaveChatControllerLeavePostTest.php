<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Domain\Chat\ChatDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
