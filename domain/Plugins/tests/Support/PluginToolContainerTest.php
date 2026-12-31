<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\PluginToolCaller;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PackedFiles;
use Domain\Plugins\Support\PluginToolContainer;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * How the container of a tool starts in an image the plugin brings, here one that scales recipes.
 */
#[TestSubject(PluginToolContainer::class)]
final class PluginToolContainerTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string IMAGE = 'ghcr.io/someone/recipes@sha256:'
        .'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const array VALUES = [
        'recipe' => "Crème \"brûlée\"\nfor 'four'",
    ];

    private PluginRelease $release;

    /**
     * What the last container was started with.
     */
    private ContainerStart $start;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $approved = $this->approvedImport($owner, '1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => [
                'image' => self::IMAGE,
                'command' => ['recipes', 'check', '{project}'],
            ],
        ]);

        $this->release = Plugin::query()->findOrFail($approved->pluginId)->releases()->findOrFail($approved->id);

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(function (ShortLivedContainer $container): ContainerResult {
            $this->start = $container->start;

            return new ContainerResult(new Some(0), 'done');
        });

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_a_command_that_reads_the_input_starts_through_our_script_with_plain_pieces(): void
    {
        $this->imageStartsWith(new None());

        $this->runTool(['recipes', 'scale', '{input}'], self::VALUES);

        $entrypoint = $this->start->entrypoint->get();

        $this->assertSame(['sh', '-c'], array_slice($entrypoint, 0, 2));
        $this->assertStringContainsString('exec "$@"', $entrypoint[2]);
        $this->assertSame(['recipes', 'scale', '/tmp/input.json'], $this->start->command);
        $this->assertSame(self::VALUES, json_decode($this->start->environment->valueOf('INPUT_0')->get(), true));
    }

    public function test_the_entrypoint_of_the_image_stays_in_front_of_the_command(): void
    {
        $this->imageStartsWith(new Some(['/usr/bin/recipes']));

        $this->runTool(['scale', '{input}'], self::VALUES);

        $this->assertSame(['/usr/bin/recipes', 'scale', '/tmp/input.json'], $this->start->command);
    }

    public function test_a_command_without_the_input_starts_as_the_image_says(): void
    {
        $this->imageStartsWith(new None());

        $this->runTool(['recipes', 'list'], self::VALUES);

        $this->assertTrue($this->start->entrypoint->isEmpty());
        $this->assertSame(['recipes', 'list'], $this->start->command);
        $this->assertNotSame('{', $this->start->environment->valueOf('INPUT_0')->get()[0]);
    }

    public function test_a_long_input_is_split_and_one_over_the_limit_is_refused(): void
    {
        $this->imageStartsWith(new None());

        $this->runTool(['recipes', 'scale', '{input}'], ['steps' => str_repeat('é', 30_000)]);

        $first = $this->start->environment->valueOf('INPUT_0')->get();

        $this->assertSame(PackedFiles::BYTES_LIMIT, strlen($first));
        $this->assertTrue($this->start->environment->valueOf('INPUT_1')->isDefined());

        $this->expectException(PluginRefused::class);

        $this->runTool(['recipes', 'scale', '{input}'], ['steps' => str_repeat('a', 8 * PackedFiles::BYTES_LIMIT)]);
    }

    public function test_a_tool_that_reads_the_copy_gets_the_names_of_the_project_and_another_does_not(): void
    {
        $copy = MountSource::of('copies')->readOnlyAt(PluginToolContainer::COPY_FOLDER);

        $reading = new PluginToolCaller('actor', 'project', [], [$copy]);
        $other = new PluginToolCaller('actor', 'project', []);

        $this->imageStartsWith(new None());

        $this->runTool(['recipes', 'report'], self::VALUES, new Some($reading));

        $names = $this->start->environment->valueOf('JOURNAL_PROJECT_NAMES')->get();

        $this->assertSame(['Orchard'], json_decode($names, true));

        $this->runTool(['recipes', 'report'], self::VALUES, new Some($other));

        $this->assertTrue($this->start->environment->valueOf('JOURNAL_PROJECT_NAMES')->isEmpty());
    }

    /**
     * Has Docker report an image with the entrypoint, or none.
     *
     * @param  Option<list<string>>  $entrypoint
     */
    private function imageStartsWith(Option $entrypoint): void
    {
        $inspection = ImageInspection::from([
            'Id' => 'sha256:recipes',
            'Os' => 'linux',
            'Architecture' => 'arm64',
            'Config' => ['Entrypoint' => $entrypoint->getOrElse([])],
            'RootFS' => [],
        ]);

        $docker = $this->createStub(DockerService::class);
        $docker->method('inspectImage')->willReturn(new Some($inspection));

        $this->app->instance(DockerService::class, $docker);
    }

    /**
     * Runs the command of a tool in the image of the plugin.
     *
     * @param  non-empty-list<string>  $command
     * @param  array<string, mixed>  $input
     * @param  Option<PluginToolCaller>  $caller
     */
    private function runTool(array $command, array $input, Option $caller = new None()): void
    {
        $this->app->make(PluginToolContainer::class)->resultOf(
            $this->release,
            $command,
            $input,
            projectNames: ['Orchard'],
            caller: $caller,
            image: new Some(CheckImage::declared(self::IMAGE, ['recipes'])),
        );
    }
}
