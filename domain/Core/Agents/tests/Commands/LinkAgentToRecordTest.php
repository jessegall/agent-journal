<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(LinkAgentToRecordCommand::class)]
final class LinkAgentToRecordTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_is_linked_once_to_a_record_it_read_twice(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $record = $this->record();
        $before = $this->countOfLinks();

        $this->dispatch(new LinkAgentToRecordCommand($agent->actorId(), $record));
        $this->dispatch(new LinkAgentToRecordCommand($agent->actorId(), $record));

        $reader = RecordReference::of(Agent::query()->forActorId($agent->actorId())->sole());

        $this->assertTrue($this->app->make(LinkReader::class)->isLinked($reader, $record));
        $this->assertDatabaseCount('record_links', $before + 1);
    }

    public function test_a_user_is_not_linked(): void
    {
        $user = $this->actor();
        $record = $this->record();
        $before = $this->countOfLinks();

        $this->dispatch(new LinkAgentToRecordCommand($user->actorId(), $record));

        $this->assertDatabaseCount('record_links', $before);
    }

    /**
     * A record to read.
     */
    private function record(): RecordReference
    {
        $inbox = $this->domain(InboxesApi::class)->create('Talk', $this->newActor());

        return RecordReference::to(Inbox::class, $inbox->id);
    }

    /**
     * How many links there are now.
     */
    private function countOfLinks(): int
    {
        return Link::query()->count();
    }
}
