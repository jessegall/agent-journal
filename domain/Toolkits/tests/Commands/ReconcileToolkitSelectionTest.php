<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\ReconcileToolkitSelection\ReconcileToolkitSelectionCommand;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Dto\TargetObservation;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Illuminate\Support\Facades\Queue;

#[CommandTest(ReconcileToolkitSelectionCommand::class)]
final class ReconcileToolkitSelectionTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_a_save_with_a_known_target_queues_one_build_and_a_second_reconcile_adds_none(): void
    {
        $profile = $this->profile();

        $this->observeTarget('claude');
        $this->saveKits($profile, 0, ['search@1']);
        $this->dispatch(new ReconcileToolkitSelectionCommand($profile->id));

        $builds = $this->buildsOf($profile);

        $this->assertCount(1, $builds);
        $this->assertTrue($builds->sole()->status->is(BuildStatus::Queued));
        $this->assertSame($this->selectionOf($profile)->applied_digest->get(), $builds->sole()->selection_digest);
        $this->assertSame('claude', $builds->sole()->target['provider']);
        $this->assertSame('claude', $this->selectionOf($profile)->last_provider->get());
    }

    public function test_a_save_with_no_known_target_observes_it_from_docker_and_then_queues_the_build(): void
    {
        $profile = $this->profile();

        $this->saveKits($profile, 0, ['python-toolkit@1']);

        $this->assertCount(1, $this->buildsOf($profile));
    }

    public function test_an_observation_from_another_catalogue_release_is_left_out(): void
    {
        Queue::fake();

        $profile = $this->profile();

        $this->saveKits($profile, 0, ['search@1']);

        $observation = TargetObservation::from([
            'generation' => 'an-earlier-release',
            'target' => $this->targetOf('claude'),
        ]);

        $this->dispatch(new ReconcileToolkitSelectionCommand($profile->id, new Some($observation)));

        $this->assertCount(0, $this->buildsOf($profile));
        Queue::assertPushed(ObserveToolkitTarget::class, 2);
    }

    public function test_an_empty_choice_queues_no_build(): void
    {
        $profile = $this->profile();

        $this->observeTarget('claude');
        $this->saveKits($profile, 0, []);

        $this->assertCount(0, $this->buildsOf($profile));
    }

    public function test_two_profiles_with_equal_choices_each_get_a_separate_build(): void
    {
        $first = $this->profile();
        $second = $this->profile(['name' => 'Reviewer']);

        $this->observeTarget('claude');

        $this->saveKits($first, 0, ['search@1']);
        $this->saveKits($second, 0, ['search@1']);

        $this->assertCount(1, $this->buildsOf($first));
        $this->assertCount(1, $this->buildsOf($second));
        $this->assertSame($this->buildsOf($first)->sole()->target_digest, $this->buildsOf($second)->sole()->target_digest);
    }

    /**
     * A target of the driver with made-up image facts.
     */
    private function targetOf(string $provider): BuildTargetData
    {
        return BuildTargetData::from([
            'machine' => 'machine-1',
            'platform' => 'linux/amd64',
            'provider' => $provider,
            'providerDigest' => str_repeat('a', 64),
            'providerImage' => 'sha256:'.str_repeat('b', 64),
            'renderer' => 'toolkit-steps/1',
            'policy' => 'checks/1',
        ]);
    }
}
