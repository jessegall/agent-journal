<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Chat\ChatDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner hands a group chat over to another member.
 */
#[TestsRoute('POST', 'chat.transfer')]
final class TransferChatControllerTransferPostTest extends GuardedRouteEntryTestCase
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

        $member = $journal->userCalled('Sam');

        return RouteCall::as(Caller::User)
            ->payload(['inboxId' => $group, 'participant' => "user:{$member->id}"])
            ->expects(HandOverInboxCommand::class, [
                'inboxId' => $group,
                'from' => $journal->actorCalled('Owner'),
                'to' => ActorReference::forUser($member->id),
            ]);
    }
}
