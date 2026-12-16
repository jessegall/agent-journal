<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Events\ToolkitSelectionChanged;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Listeners\ReconcileProfileSelection;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Illuminate\Support\Facades\Queue;

#[ListenerTest(ReconcileProfileSelection::class)]
final class ReconcileProfileSelectionTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_changing_only_the_brief_queues_nothing(): void
    {
        $profile = $this->profile();

        $this->observeTarget('claude');
        $this->saveKits($profile, 0, ['search@1']);
        $this->recordEvents();

        Queue::fake();

        $this->domain(ProfilesApi::class)->update($profile->id, UpdateProfileData::from(['brief' => 'Review the work.']));

        $this->assertNotRaised(ToolkitSelectionChanged::class);
        $this->assertCount(1, $this->buildsOf($profile));
        Queue::assertNothingPushed();
    }

    public function test_deleting_the_profile_retires_its_demand(): void
    {
        $profile = $this->profile();

        $this->observeTarget('claude');
        $this->saveKits($profile, 0, ['search@1']);
        $this->domain(ProfilesApi::class)->delete($profile->id);

        $selection = $this->selectionOf($profile);

        $this->assertTrue($selection->retired_at->isDefined());
        $this->assertSame([], $selection->applied_keys);
        $this->assertSame(1, $selection->countChoices());
    }

    public function test_moving_the_profile_to_another_driver_observes_that_drivers_target(): void
    {
        $profile = $this->profile();

        $this->observeTarget('claude');

        $this->saveKits($profile, 0, ['search@1']);

        Queue::fake();

        $this->domain(ProfilesApi::class)->update($profile->id, UpdateProfileData::from([
            'program' => 'codex',
            'model' => 'gpt-6-luna',
        ]));

        Queue::assertPushed(ObserveToolkitTarget::class, static fn (ObserveToolkitTarget $job): bool => $job->providerKey === 'codex');
        $this->assertSame('codex', $this->selectionOf($profile)->last_provider->get());
    }
}
