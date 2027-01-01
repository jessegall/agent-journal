<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\BuildToolkitImage\BuildToolkitImageCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildToolkitImageCommand::class)]
final class BuildToolkitImageTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsAccounts;
    use SeedsToolkitImages;
    use WorksToolkitAttempts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');
        $this->observeTarget('codex');
    }

    public function test_build_freezes_the_toolkits_and_requests_their_build(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);

        $stored = $this->storedImage($image);

        $this->assertTrue($stored->status->is(ImageStatus::Building));
        $this->assertSame(['search@1'], $stored->build_pins);
        $this->assertSame([], $stored->live_pins);
        $this->assertNotEmpty($this->buildsOfImage($image));
    }

    public function test_each_build_keeps_each_agent_that_asked_once(): void
    {
        $image = $this->createImage('Search', ['search']);
        $first = $this->agentActor();
        $second = $this->agentActor();
        $command = new BuildToolkitImageCommand($image->id);

        $this->buildImage($image);
        $receipt = $this->asActor($first, fn () => $this->dispatch($command));

        $this->assertSame(['isBuildAwaited' => true], $receipt->getAdditionalData());

        foreach ([$first, $second] as $agent) {
            $this->asActor($agent, fn () => $this->buildImage($image));
        }

        $builds = $this->buildsOfImage($image);

        $this->assertCount(2, $builds);

        foreach ($builds as $build) {
            $this->assertSame([$first->actorId(), $second->actorId()], $build->waiting_actor_ids);
        }
    }

    public function test_an_agent_does_not_wait_when_both_builds_are_already_ready(): void
    {
        $image = $this->createImage('Search', ['search']);
        $agent = $this->agentActor();
        $this->buildImage($image);

        foreach ($this->buildsOfImage($image) as $build) {
            $this->passBuild($build);
        }

        $command = new BuildToolkitImageCommand($image->id);
        $receipt = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->assertSame([], $this->storedImage($image)->build_waits->items());
        $this->assertArrayNotHasKey('isBuildAwaited', $receipt->getAdditionalData());
        $this->assertSame(ImageStatus::Ready, $receipt->status);

        foreach ($this->buildsOfImage($image) as $build) {
            $this->assertSame([], $build->waiting_actor_ids);
        }
    }

    public function test_an_image_without_toolkits_is_refused(): void
    {
        $image = $this->createImage('Empty');

        $this->assertThrows(
            fn () => $this->buildImage($image),
            ToolkitRefused::class,
            ToolkitRefused::emptyImage()->getMessage(),
        );
    }

    public function test_a_finished_build_is_what_agents_start_on(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());

        $stored = $this->storedImage($image);

        $this->assertTrue($stored->status->is(ImageStatus::Ready));
        $this->assertSame(['search@1'], $stored->live_pins);
        $this->assertTrue($stored->isLive());
        $this->assertFalse($stored->isChanged());
    }

    public function test_a_built_image_is_not_changed_in_whichever_order_it_names_its_toolkits(): void
    {
        $image = $this->createImage('Tools', ['search', 'json-and-yaml']);

        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());

        $this->assertFalse($this->storedImage($image)->isChanged());
    }

    public function test_a_failed_build_leaves_the_last_good_build_in_use(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());

        $this->changeToolkits($image, ['python-toolkit']);
        $this->assertTrue($this->storedImage($image)->isChanged());

        $this->buildImage($image);

        $build = $this->buildsOfImage($image)->first();

        $this->claim($build, 'secret-2');
        $this->finish($build, 1, 'secret-2', true);

        $stored = $this->storedImage($image);

        $this->assertTrue($stored->status->is(ImageStatus::Failed));
        $this->assertSame(['search@1'], $stored->live_pins);
        $this->assertSame(['python-toolkit@1'], $stored->build_pins);
    }

    public function test_a_selection_whose_build_failed_is_built_again(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);

        $failed = $this->buildsOfImage($image)->first();

        $this->claim($failed, 'secret-1');
        $this->finish($failed, 1, 'secret-1', true);
        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Failed));

        $this->buildImage($image);

        $again = ToolkitBuild::query()->findOrFail($failed->id);

        $this->assertTrue($again->status->is(BuildStatus::Queued));
        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Building));

        $this->buildImage($image);

        $this->assertSame($again->version, ToolkitBuild::query()->findOrFail($failed->id)->version);
    }

    public function test_building_a_selection_built_before_is_ready_at_once(): void
    {
        $first = $this->createImage('Search', ['search']);

        $this->buildImage($first);
        $this->passBuild($this->buildsOfImage($first)->first());

        $second = $this->createImage('Also search', ['search']);

        $this->buildImage($second);

        $this->assertTrue($this->storedImage($second)->status->is(ImageStatus::Ready));
    }
}
