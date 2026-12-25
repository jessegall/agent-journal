<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\KeptWork;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateInboxCommand::class)]
final class CreateInboxTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_inbox_is_made_with_its_first_members(): void
    {
        $this->recordEvents();

        $member = $this->newActor();

        $inbox = $this->dispatch(
            new CreateInboxCommand(CreateInboxData::new('Team'), [$member->actorId()]),
        );

        $this->assertDatabaseHas('inboxes', [
            'id' => $inbox->id,
            'label' => 'Team',
        ]);

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->actorId(),
        ]);

        $this->assertRaised(InboxCreated::class);
        $this->assertRaised(InboxMemberAdded::class);
    }

    public function test_a_member_named_twice_rolls_the_inbox_back(): void
    {
        $member = $this->newActor();

        $command = new CreateInboxCommand(CreateInboxData::new('Team'), [$member->actorId(), $member->actorId()]);

        $this->assertThrows(fn () => $this->dispatch($command), InboxRefused::class);
        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_an_inbox_an_agent_makes_keeps_what_its_turn_counts_for_and_one_of_a_user_nothing(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'work');

        $made = $this->asActor($agent, fn (): InboxResource => $this->inboxWith($user, $agent));
        $direct = $this->asActor($agent, fn (): InboxResource => $this->dispatch(
            new OpenDirectInboxCommand([$agent->actorId(), $this->newActor()->actorId()]),
        ));

        $this->assertSame($run->subjects(), $this->workBehind($made));
        $this->assertSame($run->subjects(), $this->workBehind($direct));
        $this->assertSame([], $this->workBehind($this->inboxWith($user, $agent)));
    }

    /**
     * What the maker of the inbox worked for.
     *
     * @param  InboxResource  $inbox
     * @return list<string>
     */
    private function workBehind(InboxResource $inbox): array
    {
        return $this->domain(InboxesApi::class)->findMany(InboxFilters::all()->only($inbox->id), new KeptWork());
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->openInbox('Team', $members);
    }
}
