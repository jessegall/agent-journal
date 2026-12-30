<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Commands\RefusePluginProposal\RefusePluginProposalCommand;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\WaitingPluginSource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingPluginSource::class)]
final class WaitingPluginSourceTest extends PluginPageTestCase
{
    use ProposesPlugins;
    use ReadsWaitingRecords;

    public function test_a_plugin_waits_for_an_owner_alone_until_it_is_decided(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $proposal = $this->proposedImport('1.0.0');
        [$waiting] = $this->waitingFor($this->owner, PluginProposal::class);

        $this->assertSame($proposal->title(), $waiting->title);
        $this->assertSame($this->agent->actorId(), $waiting->askerActorId->get());
        $this->assertSame([], $this->waitingFor($this->newActor(), PluginProposal::class));
        $this->assertOnlyItsAskerFinds($this->owner, PluginProposal::class);

        $this->dispatch(new RefusePluginProposalCommand($proposal->id));

        $this->assertSame([], $this->waitingFor($this->owner, PluginProposal::class));
    }
}
