<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CreatePluginProposal\CreatePluginProposalCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(CreatePluginProposalCommand::class)]
final class CreatePluginProposalTest extends PluginPageTestCase
{
    use ProposesPlugins;
    use StagesPluginReleases;

    public function test_a_package_on_this_machine_is_loaded_at_once_and_nothing_of_it_is_on(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $proposal = $this->proposedImport('1.0.0');

        $this->assertTrue($proposal->getRelease()->isStaged());
        $this->assertSame(0, Plugin::query()->sole()->projectPlugins()->count());
    }

    public function test_an_address_no_owner_chose_is_not_contacted(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->gitPrints('', times: 0);

        $proposal = $this->proposedRepository();

        $this->assertTrue($proposal->findRelease()->isEmpty());
        $this->assertSame(0, Plugin::query()->count());
    }

    public function test_a_newer_release_from_the_address_of_a_plugin_that_is_there_is_loaded_at_once(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $source = StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY, 'v1.0.0');

        Plugin::install($this->owner, 'line-counter', $source->origin());

        $this->gitPrints($this->printedLineCounter()."result\tstaged\n", times: 1);

        $this->assertTrue($this->proposedRepository()->findRelease()->isDefined());
    }

    public function test_the_same_proposal_waits_once_and_an_agent_has_no_more_than_a_few_at_a_time(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $first = $this->proposedRepository();

        $this->assertSame($first->id, $this->proposedRepository()->id);

        foreach (range(2, PluginProposal::WAITING_LIMIT) as $version) {
            $this->propose([
                'source' => 'git',
                'location' => self::REPOSITORY,
                'revision' => "v{$version}",
            ])
                ->assertHasNoErrors();
        }

        $this->propose([
            'source' => 'git',
            'location' => self::REPOSITORY,
            'revision' => 'v99',
        ])->assertHasErrors();

        $this->assertSame(PluginProposal::WAITING_LIMIT, PluginProposal::query()->count());
    }

    public function test_the_release_the_project_uses_already_is_not_proposed(): void
    {
        $project = $this->projectWithCheckout();

        $this->switchedOnFor($project, $this->approvedImport($this->owner, '1.0.0', ['project.read']));

        $this->agentIn($project);

        $this->propose([
            'source' => 'folder',
            'location' => '1.0.0',
        ])->assertHasErrors();

        $this->assertSame(0, PluginProposal::query()->count());
    }

    public function test_a_release_older_than_the_one_the_project_uses_is_not_proposed(): void
    {
        $project = $this->projectWithCheckout();

        $this->switchedOnFor($project, $this->approvedImport($this->owner, '2.0.0', ['project.read']));

        $this->agentIn($project);
        $this->importFolder('1.0.0');

        $this->propose([
            'source' => 'folder',
            'location' => '1.0.0',
        ])->assertHasErrors([__('plugins.proposal.refused.in_use', ['version' => '2.0.0'])]);

        $this->assertSame(0, PluginProposal::query()->count());
    }
}
