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
 * The owner removes a member from a group chat they manage, with the payload the page records.
 */
#[TestsRoute('POST', 'chat.remove-member')]
final class RemoveParticipantControllerRemoveMemberPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_removing_a_member_from_the_members_list_detaches_it_too(): void
    {
        $group = $this->groupWithSam($this->journal);

        $recorded = RouteCall::recorded('chat-remove-member', [
            '01JPAGEREQUESTINBOX0000000' => $group,
            '01JPAGEREQUESTMEMBER000000' => $this->journal->userCalled('Sam')->id,
        ]);
        $removesSam = $this->removesSam($recorded, $group);
        $this->assertReachedAndDispatchesItsCommands($removesSam);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $group = $this->groupWithSam($journal);

        $recorded = RouteCall::recorded('chat-transfer', [
            '01JPAGEREQUESTINBOX0000000' => $group,
            '01JPAGEREQUESTMEMBER000000' => $journal->userCalled('Sam')->id,
        ]);

        return $this->removesSam($recorded, $group);
    }

    /**
     * A group of the owner and Sam; its inbox id.
     */
    private function groupWithSam(TestJournal $journal): string
    {
        $journal->owner()->user('Sam')->admitInboxMember('Sam');

        return $journal->run(new OpenInboxCommand([
            $journal->actorCalled('Owner'),
            $journal->actorCalled('Sam'),
        ], 'Design'))->get()->id;
    }

    /**
     * The recorded call detaches Sam from the group.
     */
    private function removesSam(RouteCall $call, string $group): RouteCall
    {
        return $call->expects(RemoveInboxMembersCommand::class, [
            'inboxId' => $group,
            'actors' => [$this->journal->actorCalled('Sam')],
        ]);
    }
}
