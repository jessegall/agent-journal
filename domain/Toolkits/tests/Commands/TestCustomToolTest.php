<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\TestCustomTool\TestCustomToolCommand;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Database\Eloquent\Collection;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TestCustomToolCommand::class)]
final class TestCustomToolTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
    use SeedsAccounts;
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

    public function test_a_test_saves_the_tool_and_builds_the_image_with_it_while_the_image_stays_as_it_was(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->pressTestBuild($image);

        $stored = $this->storedImage($image);
        $builds = $this->readTestBuilds($image);

        $this->assertSame('kubectx-toolkit', $stored->test_toolkit->get());
        $this->assertSame(['search'], $stored->toolkits);
        $this->assertTrue($stored->status->is(ImageStatus::NotBuilt));
        $this->assertTrue($stored->build_digest->isEmpty());
        $this->assertNotEmpty($builds);
        $this->assertEqualsCanonicalizing(['search@1', 'kubectx-toolkit@1'], $builds->first()->manifest->pins());
    }

    public function test_a_passed_test_never_becomes_the_build_agents_start_on(): void
    {
        $image = $this->createImage('Infra');

        $this->pressTestBuild($image);

        $build = $this->readTestBuilds($image)->first();

        $this->claim($build, 'secret-1');
        $this->probe($build, 1, 'secret-1', 'kubectx', ProbeStatus::Passed);
        $this->finish($build, 1, 'secret-1');

        $stored = $this->storedImage($image);

        $this->assertTrue($build->refresh()->status->is(BuildStatus::Ready));
        $this->assertTrue($stored->status->is(ImageStatus::NotBuilt));
        $this->assertFalse($stored->isLive());
        $this->assertSame([], $stored->toolkits);
    }

    public function test_only_a_user_tries_out_lines(): void
    {
        $image = $this->createImage('Search', ['search']);
        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->pressTestBuild($image)),
            ToolkitRefused::class,
        );
        $this->assertSame([], $this->readTestBuilds($image)->all());
    }

    /**
     * Presses Test build on a new kubectx tool of the image.
     */
    private function pressTestBuild(ToolkitImageResource $image): void
    {
        $data = CustomToolData::new('kubectx', 'RUN apt-get install -y kubectx', 'kubectx --help');

        $this->dispatch(new TestCustomToolCommand($image->id, $data));
    }

    /**
     * The builds of the image's last test.
     *
     * @return Collection<int, ToolkitBuild>
     */
    private function readTestBuilds(ToolkitImageResource $image): Collection
    {
        $digest = $this->storedImage($image)->test_digest->getOrElse('');

        return ToolkitBuild::query()->forSelection($digest)->get();
    }
}
