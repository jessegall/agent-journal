<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\TryNotesAgentStart\TryNotesAgentStartCommand;
use Domain\TestExtension\Data\TryNotesAgentStartData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TryNotesAgentStartCommand::class)]
final class TryNotesAgentStartTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_it_says_nothing_waited_to_who_may_write_in_the_chat_and_refuses_anyone_else(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Notes', $this->actor(), $agent)->id;
        $data = new TryNotesAgentStartData($agent->actorId(), $chatId);

        $this->assertFalse($this->dispatch(new TryNotesAgentStartCommand($data)));

        $this->current()->actAs($this->newActor());

        $this->assertThrows(fn () => $this->dispatch(new TryNotesAgentStartCommand($data)), AgentRefused::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
