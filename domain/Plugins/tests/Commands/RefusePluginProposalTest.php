<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\RefusePluginProposal\RefusePluginProposalCommand;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RefusePluginProposalCommand::class)]
final class RefusePluginProposalTest extends PluginPageTestCase
{
    use ProposesPlugins;

    public function test_a_refused_plugin_leaves_nothing_behind_and_the_agent_hears_it(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $proposal = $this->proposedImport('1.0.0');
        $title = $proposal->title();

        $this->dispatch(new RefusePluginProposalCommand($proposal->id));

        $this->assertSame(PluginProposalStatus::Refused, $proposal->refresh()->status);
        $this->assertSame(0, Plugin::query()->count());
        $this->assertNotSame('', $title);
        $this->assertNotSame('', $this->lineForAgent());
    }

    public function test_only_the_release_that_came_with_the_proposal_goes(): void
    {
        $project = $this->projectWithCheckout();
        $used = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $staged = $this->stagedImport('2.0.0');

        $this->switchedOnFor($project, $used);

        $this->agentIn($project);

        foreach (['2.0.0', '3.0.0'] as $version) {
            $this->dispatch(new RefusePluginProposalCommand($this->proposedImport($version)->id));
        }

        $this->assertEqualsCanonicalizing([$used->id, $staged->id], Plugin::query()->sole()->releases()->pluck('id')->all());
    }

    public function test_only_an_owner_refuses_it(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $proposal = $this->proposedImport('1.0.0');

        foreach ([$this->agent, $this->newActor()] as $actor) {
            $this->assertNotDecidedBy($actor, new RefusePluginProposalCommand($proposal->id), $proposal);
        }
    }
}
