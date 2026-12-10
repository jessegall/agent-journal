<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Chat\ChatDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner adds a user to a group chat they manage, with the payload the page records.
 */
#[TestsRoute('POST', 'chat.add-member')]
final class AddParticipantControllerAddMemberPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Cy')->user('Bo')->admitInboxMember('Bo');

        $group = $journal->run(new OpenInboxCommand([
            $journal->actorCalled('Owner'),
            $journal->actorCalled('Bo'),
        ], 'Design'))->get()->id;

        $candidate = $journal->userCalled('Cy');

        return RouteCall::recorded('chat-add-member', [
            '01JPAGEREQUESTINBOX0000000' => $group,
            '01JPAGEREQUESTCANDIDATE000' => $candidate->id,
        ])
            ->expects(JoinInboxCommand::class, [
                'inboxId' => $group,
                'actor' => ActorReference::forUser($candidate->id),
            ]);
    }
}
