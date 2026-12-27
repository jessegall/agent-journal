<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\LoadPluginProposal\LoadPluginProposalCommand;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(LoadPluginProposalCommand::class)]
final class LoadPluginProposalTest extends PluginPageTestCase
{
    use ProposesPlugins;
    use StagesPluginReleases;

    public function test_an_owner_loads_a_new_address_to_review_it(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->gitPrints($this->printedShippedPackage()."result\tstaged\n", times: 1);

        $proposal = $this->proposedRepository();

        $this->dispatch(new LoadPluginProposalCommand($proposal->id));

        $this->assertTrue($proposal->refresh()->isWaiting());
        $this->assertTrue($proposal->getRelease()->isStaged());
    }

    public function test_an_address_that_cannot_be_reached_ends_the_proposal_and_the_agent_hears_why(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->gitPrints("result\tunreachable\n", times: 1);

        $proposal = $this->proposedRepository();

        $this->dispatch(new LoadPluginProposalCommand($proposal->id));

        $this->assertSame(PluginProposalStatus::Failed, $proposal->refresh()->status);
        $this->assertStringContainsString(__('plugins.refused.unreachable'), $this->lineForAgent());
        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_only_an_owner_has_the_address_contacted(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->gitPrints('', times: 0);

        $proposal = $this->proposedRepository();

        foreach ([$this->agent, $this->newActor()] as $actor) {
            $this->assertNotDecidedBy($actor, new LoadPluginProposalCommand($proposal->id), $proposal);
        }
    }
}
