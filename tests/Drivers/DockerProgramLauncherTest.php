<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentContainer;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerProgramLauncher;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\Exceptions\ProgramImagePreparing;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Options\None;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use LogicException;
use Override;

#[Tests(DockerProgramLauncher::class)]
final class DockerProgramLauncherTest extends EngineTestCase
{
    /**
     * The id of the actor whose containers and volumes the tests make.
     */
    private string $actorId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actorId = $this->newActor()->getKey();
    }

    public function test_an_agents_turns_run_in_one_container_of_its_provider_that_outlives_each_turn(): void
    {
        $docker = $this->dockerMock();

        $start = new ProgramStartOptions($this->actorId, 'claude', [
            '--print',
            '--model',
            'haiku',
        ], '/projects/scratch', new EnvironmentVariableBag()->with('JOURNAL_TOKEN', 't1'), accountId: None::create());

        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start($start);
        $launcher->start($start);

        $this->assertCount(1, $docker->builtImages);
        $this->assertStringStartsWith('journal-image:', $docker->builtImages[0]->name());

        $this->assertStringContainsString(
            '@anthropic-ai/claude-code',
            (string) file_get_contents($docker->builtImages[0]->dockerfile()),
        );

        $this->assertCount(1, $docker->startedContainers);

        $container = $docker->startedContainers[0];

        $this->assertSame(new AgentContainer($this->actorId)->name(), $container->name);
        $this->assertSame(['sleep', 'infinity'], $container->command);
        $this->assertSame('/projects/scratch', $container->workingFolder->getOrElse(null));
        $this->assertSame(Mount::DRIVER_STDIO_FOLDER, $container->mounts[0]->target);
        $this->assertCount(2, $docker->execs);

        $turn = $docker->execs[1]['start'];

        $this->assertSame(['JOURNAL_TOKEN=t1'], $turn->environment->entries());

        $provider = array_last($turn->command);

        $this->assertIsString($provider);

        $turnPath = substr($provider, strrpos($provider, ' ') + 1, -strlen(',setsid'));

        $this->assertMatchesRegularExpression('#^/run/journal-driver/[0-9a-z]{26}$#', $turnPath);

        $turnFolder = $container->mounts[0]->source->get().substr($turnPath, strlen(Mount::DRIVER_STDIO_FOLDER));
        $argv = json_decode((string) file_get_contents($turnFolder.'/argv.json'), true);

        $this->assertSame(['claude', '--print', '--model', 'haiku'], $argv);
    }

    public function test_the_folders_a_turn_names_are_mounted_in_the_agent_container(): void
    {
        $docker = $this->dockerMock();
        $chatFiles = Mount::writable('/srv/journal/uploads/inboxes/01jinbox', '/uploads/inboxes/01jinbox');

        $this->app->make(DockerProgramLauncher::class)->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
                mounts: [
                    $chatFiles,
                ],
            ),
        );

        $this->assertContains($chatFiles, $docker->startedContainers[0]->mounts);
    }

    public function test_the_published_instructions_folder_is_mounted_where_each_image_links_its_program(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $claude = new ProgramStartOptions(
            $this->actorId,
            'claude',
            [
                '--print',
            ],
            '/projects/atlas',
            accountId: None::create(),
        );

        $codex = new ProgramStartOptions(
            $this->newActor()->getKey(),
            'codex',
            [
                'exec',
            ],
            '/projects/atlas',
            accountId: None::create(),
        );

        $launcher->start($claude->withInstructions('/srv/journal/instructions/01jactor'));
        $launcher->start($claude->withInstructions('/srv/journal/instructions/01jactor'));
        $launcher->start($codex->withInstructions('/srv/journal/instructions/01jactorb'));

        $claudeMounts = array_map(self::describe(...), $docker->startedContainers[0]->mounts);
        $codexMounts = array_map(self::describe(...), $docker->startedContainers[1]->mounts);

        $this->assertCount(2, $docker->startedContainers);
        $this->assertContains('/srv/journal/instructions/01jactor:'.Mount::INSTRUCTIONS_FOLDER.':ro', $claudeMounts);
        $this->assertContains('/srv/journal/instructions/01jactorb:'.Mount::INSTRUCTIONS_FOLDER.':ro', $codexMounts);

        $dockerfiles = implode("\n", array_map(self::dockerfileOf(...), $docker->builtImages));

        $this->assertMatchesRegularExpression(
            '#/journal/instructions/current/AGENTS\.md\s+/home/agent/\.claude/CLAUDE\.md#',
            $dockerfiles,
        );

        $this->assertMatchesRegularExpression(
            '#/journal/instructions/current/AGENTS\.md\s+/home/agent/\.codex/AGENTS\.md#',
            $dockerfiles,
        );

        $this->assertMatchesRegularExpression(
            '#/journal/instructions/current/skills\s+/home/agent/\.claude/skills#',
            $dockerfiles,
        );

        $this->assertMatchesRegularExpression(
            '#/journal/instructions/current/skills\s+/home/agent/\.agents/skills#',
            $dockerfiles,
        );
    }

    public function test_a_start_without_published_instructions_mounts_none(): void
    {
        $docker = $this->dockerMock();

        $this->app->make(DockerProgramLauncher::class)->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/atlas',
                accountId: None::create(),
            ),
        );

        $targets = array_map(static fn (Mount $mount): string => $mount->target, $docker->startedContainers[0]->mounts);

        $this->assertNotContains(Mount::INSTRUCTIONS_FOLDER, $targets);
    }

    public function test_a_turn_in_another_folder_replaces_the_agent_container(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->start(
            new ProgramStartOptions($this->actorId, 'claude', ['--print'], '/projects/site', accountId: None::create()),
        );

        $this->assertCount(2, $docker->startedContainers);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_turn_in_another_folder_waits_while_a_command_runs_in_the_background_of_the_container(): void
    {
        $docker = $this->dockerMock();
        $actor = $this->actor();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $scratchStart = new ProgramStartOptions(
            $actor->getKey(),
            'claude',
            [
                '--print',
            ],
            '/projects/scratch',
            accountId: None::create(),
        );

        $launcher->start($scratchStart);

        $this->workInRun($actor, 'x');

        $processes = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $processes->shouldReceive('refusalFor')->andReturn(None::create());
        $processes->shouldReceive('start')->andReturnTrue();

        $data = CreateBackgroundProcessData::from(['name' => 'server', 'command' => 'npm start']);

        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $siteStart = new ProgramStartOptions(
            $actor->getKey(),
            'claude',
            [
                '--print',
            ],
            '/projects/site',
            accountId: None::create(),
        );

        $launcher->assertStartable($scratchStart);

        $this->assertThrows(fn () => $launcher->start($siteStart), ProgramStartRefused::class);
        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame([], $docker->removedContainers);
    }

    public function test_an_agent_container_runs_on_its_image_by_id_and_names_it_so_a_changed_image_replaces_it(): void
    {
        $docker = $this->dockerMock();

        $this->app->make(DockerProgramLauncher::class)->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $imageId = $docker->heldImages[$docker->builtImages[0]->name()];

        $this->assertSame($imageId, $docker->startedContainers[0]->labels['journal.image']);
        $this->assertSame($imageId, $docker->startedContainers[0]->image);
    }

    public function test_a_start_whose_image_is_not_built_yet_requests_it_once_and_is_tried_again_later(): void
    {
        $this->dockerMock();

        Queue::fake();

        $start = new ProgramStartOptions(
            $this->actorId,
            'claude',
            [
                '--print',
            ],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerProgramLauncher::class)->assertStartable($start),
            ProgramImagePreparing::class,
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerProgramLauncher::class)->assertStartable($start),
            ProgramImagePreparing::class,
        );

        Queue::assertPushed(PrepareProviderImage::class, 1);
    }

    public function test_stopping_an_agents_container_removes_it(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->stopAgentContainer($this->actorId);

        $this->assertSame(['container-1'], $docker->removedContainers);
        $this->assertTrue($docker->inspectNamed(new AgentContainer($this->actorId)->name())->isEmpty());
    }

    public function test_a_terminal_program_runs_in_a_pseudo_terminal_of_a_separate_session(): void
    {
        $docker = $this->dockerMock();

        $start = new ProgramStartOptions($this->actorId, 'claude', [
            '--model',
            'haiku',
            'Hello',
        ], '/projects/scratch', accountId: None::create());

        $this->app->make(DockerProgramLauncher::class)->startTerminal($start);

        $command = $docker->startedContainers[0]->command;

        $this->assertSame('EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr', end($command));
    }

    public function test_the_scratch_folder_is_a_lasting_volume_of_the_actor_kept_across_containers(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerProgramLauncher::class);

        $launcher->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->start(
            new ProgramStartOptions($this->actorId, 'claude', ['--print'], '/projects/site', accountId: None::create()),
        );

        $first = $this->scratchMountOf($docker->startedContainers[0]);
        $second = $this->scratchMountOf($docker->startedContainers[1]);

        $this->assertSame(MountType::Volume, $first->type);
        $this->assertSame($first->source->get(), $second->source->get());
        $this->assertCount(1, $docker->volumes);
    }

    public function test_files_of_a_container_made_before_the_scratch_volume_move_into_it(): void
    {
        $docker = $this->dockerMock();
        $shared = $this->sharedFolder();

        $docker->startContainer(new ContainerStart(
            image: 'journal-agent-claude',
            name: new AgentContainer($this->actorId)->name(),
            command: [
                'sleep',
                'infinity',
            ],
        ));

        File::put("{$shared}/scratch.tar.packing", 'packed');

        $this->app->make(DockerProgramLauncher::class)->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $pack = $docker->execs[0];
        $unpack = $docker->execs[1];

        $this->assertSame('container-1', $pack['containerId']);

        $this->assertSame([
            'tar',
            '-C',
            '/projects/scratch',
            '-cf',
            '/run/journal-driver/scratch.tar.packing',
            '.',
        ], $pack['start']->command);

        $this->assertSame('container-2', $unpack['containerId']);

        $this->assertSame([
            'journal-scratch-unpack',
            '/run/journal-driver/scratch.tar',
            '/projects/scratch',
        ], $unpack['start']->command);

        $this->assertFileExists("{$shared}/scratch.tar");
    }

    public function test_files_left_by_a_copy_that_stopped_halfway_are_unpacked_at_the_next_start(): void
    {
        $docker = $this->dockerMock();

        File::put($this->sharedFolder().'/scratch.tar', 'packed');

        $this->app->make(DockerProgramLauncher::class)->start(
            new ProgramStartOptions(
                $this->actorId,
                'claude',
                [
                    '--print',
                ],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $this->assertSame('journal-scratch-unpack', $docker->execs[0]['start']->command[0]);
    }

    /**
     * The mount of the container's scratch folder.
     */
    private function scratchMountOf(ContainerStart $container): Mount
    {
        return array_find(
            $container->mounts,
            static fn (Mount $mount): bool => $mount->target === '/projects/scratch',
        ) ?? throw new LogicException('No scratch mount.');
    }

    /**
     * The folder the actor's containers share with the journal, made for the test.
     */
    private function sharedFolder(): string
    {
        $folder = new AgentContainer($this->actorId)->sharedFolderIn(storage_path('framework/testing/driver-stdio'));

        File::deleteDirectory($folder);

        File::ensureDirectoryExists($folder);

        return $folder;
    }

    /**
     * A Docker mock the launcher uses, with the stdio folders under the test storage.
     */
    public function test_a_start_with_a_receipt_runs_on_the_exact_image_of_the_receipt(): void
    {
        $docker = $this->dockerMock();

        $docker->heldImages['journal-image:chosen'] = 'sha256:chosen';

        $start = new ProgramStartOptions(
            $this->actorId,
            'claude',
            [
                '--print',
            ],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->app->make(DockerProgramLauncher::class)->start(
            $start->withProgramImage($this->receipt('sha256:chosen')),
        );

        $this->assertSame([], $docker->builtImages);
        $this->assertSame('sha256:chosen', $docker->startedContainers[0]->image);
    }

    public function test_a_receipt_whose_image_docker_no_longer_holds_is_refused(): void
    {
        $this->dockerMock();

        $start = new ProgramStartOptions(
            $this->actorId,
            'claude',
            [
                '--print',
            ],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerProgramLauncher::class)->start(
                $start->withProgramImage($this->receipt('sha256:gone')),
            ),
            ProgramStartRefused::class,
        );
    }

    /**
     * The receipt of an image on the mock Docker's machine.
     */
    private function receipt(string $imageDigest): ProgramImageData
    {
        return ProgramImageData::from([
            'selectionDigest' => 'selection-1',
            'providerDigest' => 'provider-1',
            'machine' => '00000000-0000-4000-8000-000000000001',
            'platform' => 'linux/arm64',
            'imageDigest' => $imageDigest,
            'proofDigest' => 'proof-1',
            'programs' => [
                'rg',
            ],
        ]);
    }

    /**
     * @return SeenDocker
     */
    private function dockerMock(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        config(['journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio')]);

        $this->sharedFolder();

        return $docker;
    }

    /**
     * The mount as Docker writes it: its source, its target and ro or rw.
     */
    private static function describe(Mount $mount): string
    {
        $access = $mount->isReadOnly ? 'ro' : 'rw';

        return "{$mount->source->get()}:{$mount->target}:{$access}";
    }

    /**
     * The Dockerfile an image was built from.
     */
    private static function dockerfileOf(DockerImage $image): string
    {
        return (string) file_get_contents($image->dockerfile());
    }
}
