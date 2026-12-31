<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Plugins\Commands\ApprovePluginProposal\ApprovePluginProposalCommand;
use Domain\Plugins\Commands\RefusePluginProposal\RefusePluginProposalCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Exceptions\PluginProposalRefused;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ApprovePluginProposalCommand::class)]
final class ApprovePluginProposalTest extends PluginPageTestCase
{
    use ProposesPlugins;

    public function test_an_owner_approves_a_new_plugin_and_it_is_on_in_the_project_of_the_agent(): void
    {
        $project = $this->projectWithCheckout();

        $this->agentIn($project);

        $proposal = $this->proposedImport('1.0.0');
        $checkoutId = new Some($project->workingCheckouts()->firstOrFail()->id);

        $this->dispatch(new ApprovePluginProposalCommand($proposal->id, 0, $checkoutId));

        $choice = Plugin::query()->sole()->projectPlugins()->sole();

        $this->assertTrue($choice->isOn());
        $this->assertSame([$project->id, $proposal->release_id->get()], [$choice->project_id, $choice->release_id]);
        $this->assertSame(PluginProposalStatus::Approved, $proposal->refresh()->status);
        $this->assertStringContainsString($proposal->title(), $this->lineForAgent());
    }

    public function test_an_approved_update_moves_the_project_to_exactly_that_release(): void
    {
        $project = $this->projectWithCheckout();
        $first = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $choice = $this->switchedOnFor($project, $first);

        $this->agentIn($project);

        $proposal = $this->proposedImport('2.0.0');

        $this->dispatch(new ApprovePluginProposalCommand($proposal->id, $choice->grantRevision));

        $this->assertSame($proposal->release_id->get(), Plugin::query()->sole()->projectPlugins()->sole()->release_id);
    }

    public function test_a_card_a_newer_version_overtook_closes_and_the_newer_version_stays(): void
    {
        $project = $this->projectWithCheckout();
        $choice = $this->switchedOnFor($project, $this->approvedImport($this->owner, '1.0.0', ['project.read']));

        $this->agentIn($project);

        $proposal = $this->proposedImport('2.0.0');
        $newer = $this->approvedImport($this->owner, '3.0.0', ['project.read']);
        $data = UpdateProjectPluginData::new($newer->digest, $choice->grantRevision);

        $this->asActor($this->owner, fn () => $this->dispatch(
            new UpdateProjectPluginCommand($choice->pluginId, $choice->id, $newer->id, $data),
        ));

        $this->assertSame(PluginProposalStatus::Replaced, $proposal->refresh()->status);
        $this->assertSame(__('plugins.proposal.status.replaced', ['version' => '3.0.0']), $proposal->statusLabel());
        $this->assertStringContainsString('3.0.0', $this->lineForAgent());
        $this->assertThrows(
            fn () => $this->dispatch(new ApprovePluginProposalCommand($proposal->id, $choice->grantRevision + 1)),
            PluginProposalRefused::class,
        );
        $this->assertSame($newer->id, Plugin::query()->sole()->projectPlugins()->sole()->release_id);
    }

    public function test_switching_the_plugin_on_from_its_page_closes_its_card_and_no_older_one_goes_on(): void
    {
        $project = $this->projectWithCheckout();
        $older = $this->approvedImport($this->owner, '0.9.0', ['project.read']);

        $this->agentIn($project);

        $proposal = $this->proposedImport('1.0.0');
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read']);
        $choice = $this->switchedOnFor($project, $release);

        $this->assertSame(PluginProposalStatus::Replaced, $proposal->refresh()->status);
        $this->assertSame(__('plugins.proposal.status.in_use', ['version' => '1.0.0']), $proposal->statusLabel());

        $switchOn = new SwitchPluginOnCommand($older->pluginId, $older->id, $project->id, $choice->grantRevision);

        $this->assertThrows(
            fn () => $this->asActor($this->owner, fn () => $this->dispatch($switchOn)),
            PluginRefused::class,
        );
        $this->assertSame($release->id, Plugin::query()->sole()->projectPlugins()->sole()->release_id);
    }

    public function test_neither_the_agent_nor_a_user_who_is_no_owner_approves_it(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $proposal = $this->proposedImport('1.0.0');

        foreach ([$this->agent, $this->newActor()] as $actor) {
            $this->assertNotDecidedBy($actor, new ApprovePluginProposalCommand($proposal->id), $proposal);
        }

        $this->assertTrue($proposal->getRelease()->isStaged());
        $this->assertSame(0, Plugin::query()->sole()->projectPlugins()->count());
    }

    public function test_nothing_is_approved_when_the_project_changed_after_the_card_was_shown(): void
    {
        $project = $this->projectWithCheckout();
        $choice = $this->switchedOnFor($project, $this->approvedImport($this->owner, '1.0.0', ['project.read']));

        $this->agentIn($project);

        $proposal = $this->proposedImport('2.0.0');

        $this->assertNotDecidedBy(
            $this->owner,
            new ApprovePluginProposalCommand($proposal->id, $choice->grantRevision - 1),
            $proposal,
        );
        $this->assertTrue($proposal->getRelease()->isStaged());
    }

    public function test_a_plugin_that_is_not_loaded_and_one_that_was_refused_are_not_approved(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->gitPrints('', times: 0);

        $unloaded = $this->proposedRepository();
        $refused = $this->proposedImport('1.0.0');

        $this->dispatch(new RefusePluginProposalCommand($refused->id));

        foreach ([$unloaded, $refused] as $proposal) {
            $approve = fn () => $this->dispatch(new ApprovePluginProposalCommand($proposal->id));

            $this->assertThrows($approve, PluginProposalRefused::class);
        }
    }
}
