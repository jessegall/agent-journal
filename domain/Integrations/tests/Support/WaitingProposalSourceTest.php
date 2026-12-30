<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\WaitingProposalSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingProposalSource::class)]
final class WaitingProposalSourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsProposals;

    public function test_a_proposal_waits_for_the_user_it_was_made_to_until_it_expires(): void
    {
        $proposal = $this->proposal();
        [$waiting] = $this->waitingFor($this->user, IntegrationProposal::class);

        $this->assertSame($proposal->name, $waiting->title);
        $this->assertSame(route('integrations.proposals.show', $proposal->id), $waiting->address);
        $this->assertSame($this->chatId, $waiting->place->get()->id);
        $this->assertSame([], $this->waitingFor($this->newActor(), IntegrationProposal::class));
        $this->assertOnlyItsAskerFinds($this->user, IntegrationProposal::class);

        $this->travelTo($proposal->expires_at->addMinute());

        $this->assertSame([], $this->waitingFor($this->user, IntegrationProposal::class));
    }
}
