<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\ContainerNotMade;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use GuzzleHttp\Psr7;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerDriverLauncher::class)]
final class DockerDriverLauncherTest extends EngineTestCase
{
    use SeedsAccounts;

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

        $this->actorId = $this->newActor()->actorId();
    }

    public function test_an_agents_turns_run_in_one_container_of_its_provider_that_outlives_each_turn(): void
    {
        $docker = $this->dockerMock();

        $start = new DriverProcessOptions($this->actorId, 'claude', [
            '--print',
            '--model',
            'haiku',
        ], '/projects/scratch', new EnvironmentVariableBag()->with('JOURNAL_TOKEN', 't1'), accountId: None::create());

        $launcher = $this->app->make(DockerDriverLauncher::class);

        $launcher->start($start);
        $launcher->start($start);

        $this->assertCount(1, $docker->builtImages);
        $this->assertStringStartsWith('journal-image:', $docker->builtImages[0]->name());

        $haystack = (string) file_get_contents($docker->builtImages[0]->dockerfile());

        $this->assertStringContainsString(
            '@anthropic-ai/claude-code',
            $haystack,
        );

        $this->assertCount(1, $docker->startedContainers);

        $container = $docker->startedContainers[0];

        $this->assertSame(new AgentContainer($this->actorId)->name(), $container->name);
        $this->assertSame(['sleep', 'infinity'], $container->command);
        $this->assertEquals($this->app->make(MachineShares::class)->limitPerContainer(), $container->limit);
        $this->assertTrue($container->limit->isDefined());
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

    public function test_an_agent_writes_in_the_folder_of_its_processes_and_in_that_of_its_turn_only(): void
    {
        $this->dockerMock();

        $folder = $this->sharedFolder();

        symlink(storage_path('framework/testing'), "{$folder}/processes");

        $this->app->make(DockerDriverLauncher::class)->start(
            new DriverProcessOptions($this->actorId, 'claude', ['--print'], '/projects/scratch', accountId: None::create()),
        );

        $turn = array_find(File::directories($folder), static fn (string $path): bool => basename($path) !== 'processes');

        $this->assertSame('0755', File::chmod($folder));
        $this->assertSame('0777', File::chmod("{$folder}/processes"));
        $this->assertSame('dir', File::type("{$folder}/processes"));
        $this->assertSame('0777', File::chmod($turn));
        $this->assertFileExists("{$turn}/argv.json");
        $this->assertFileDoesNotExist("{$turn}/settings");
    }

    public function test_the_settings_of_a_run_lie_beside_its_command_line(): void
    {
        $this->dockerMock();

        $folder = $this->sharedFolder();
        $start = new DriverProcessOptions($this->actorId, 'codex', ['exec'], '/projects/scratch');

        $this->app->make(DockerDriverLauncher::class)->start($start->withSettings(new Some("web_search = \"disabled\"\n")));

        $turn = array_find(File::directories($folder), static fn (string $path): bool => basename($path) !== 'processes');

        $this->assertSame("web_search = \"disabled\"\n", File::get("{$turn}/settings"));
    }

    public function test_the_folders_a_turn_names_are_mounted_in_the_agent_container(): void
    {
        $docker = $this->dockerMock();
        $chatFiles = Mount::writable('/srv/journal/uploads/inboxes/01jinbox', '/uploads/inboxes/01jinbox');

        $this->app->make(DockerDriverLauncher::class)->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
                '/projects/scratch',
                accountId: None::create(),
                mounts: [$chatFiles],
            ),
        );

        $this->assertContains($chatFiles, $docker->startedContainers[0]->mounts);
    }

    public function test_the_published_instructions_folder_is_mounted_where_each_image_links_its_driver(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $claude = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--print'],
            '/projects/atlas',
            accountId: None::create(),
        );

        $codex = new DriverProcessOptions(
            $this->newActor()->actorId(),
            'codex',
            ['exec'],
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

        $this->app->make(DockerDriverLauncher::class)->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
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
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $launcher->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->start(
            new DriverProcessOptions($this->actorId, 'claude', ['--print'], '/projects/site', accountId: None::create()),
        );

        $this->assertCount(2, $docker->startedContainers);
        $this->assertSame(['container-1'], $docker->removedContainers);
    }

    public function test_a_turn_on_another_account_replaces_the_agent_container_of_the_same_image_and_folder(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $this->actor();

        $accountIds = [$this->codexAccount('First'), $this->codexAccount('Second')];

        foreach ([$accountIds[0], ...$accountIds] as $accountId) {
            $launcher->start(
                new DriverProcessOptions($this->actorId, 'codex', ['app-server'], '/projects/scratch', accountId: new Some($accountId)),
            );
        }

        [$first, $second] = $docker->startedContainers;

        $this->assertCount(2, $docker->startedContainers);
        $this->assertSame(['container-1'], $docker->removedContainers);
        $this->assertSame($first->image, $second->image);

        $actual = array_filter(
            array_map(self::describe(...), $second->mounts),
            static fn (string $mount): bool => str_contains($mount, $accountIds[0]),
        );

        $this->assertSame([], $actual);
    }

    public function test_a_turn_in_another_folder_waits_while_a_command_runs_in_the_background_of_the_container(): void
    {
        $docker = $this->dockerMock();
        $actor = $this->actor();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $scratchStart = new DriverProcessOptions(
            $actor->actorId(),
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $startedActorIds = [];

        Event::listen(AgentContainerStarted::class, static function (
            AgentContainerStarted $started,
        ) use (&$startedActorIds): void {
            $startedActorIds[] = $started->actorId;
        });

        $launcher->start($scratchStart);

        $this->assertSame([$actor->actorId()], $startedActorIds);

        $this->workInRun($actor, 'x');

        $processes = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $processes->shouldReceive('refusalFor')->andReturn(None::create());
        $processes->shouldReceive('start')->andReturnTrue();
        $isStarted = $processes->shouldReceive('isHandedOver')->andReturnTrue();

        $data = CreateBackgroundProcessData::new('server', 'npm start');

        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $siteStart = new DriverProcessOptions(
            $actor->actorId(),
            'claude',
            ['--print'],
            '/projects/site',
            accountId: None::create(),
        );

        $steps = [StartStep::StartDriver, StartStep::ReadPrompt, StartStep::WaitForProvider];

        $this->assertSame($steps, $launcher->stepsOf($scratchStart));

        $this->assertThrows(fn () => $launcher->start($siteStart), CommandsStillRunning::class);
        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame([], $docker->removedContainers);

        $isStarted->andReturnFalse();
        $launcher->start($siteStart);

        $this->assertCount(2, $docker->startedContainers);
    }

    public function test_an_agent_container_runs_on_its_image_by_id_and_names_it_so_a_changed_image_replaces_it(): void
    {
        $docker = $this->dockerMock();

        $this->app->make(DockerDriverLauncher::class)->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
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

        $start = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerDriverLauncher::class)->stepsOf($start),
            DriverImagePreparing::class,
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerDriverLauncher::class)->stepsOf($start),
            DriverImagePreparing::class,
        );

        Queue::assertPushed(PrepareProviderImage::class, 1);
    }

    #[TestWith([409, ContainerNotMade::class])]
    #[TestWith([500, ContainerNotMade::class])]
    #[TestWith([400, RequestException::class])]
    public function test_a_start_waits_while_docker_is_too_busy_to_make_the_container(int $status, string $failure): void
    {
        $response = new Response(new Psr7\Response($status));

        $this->dockerMock(new Some(static fn (): never => throw new RequestException($response)));

        $start = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->assertThrows(fn () => $this->app->make(DockerDriverLauncher::class)->start($start), $failure);
    }

    public function test_stopping_an_agents_container_removes_it(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $launcher->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->stopAgentContainer($this->actorId);

        $this->assertSame(['container-1'], $docker->removedContainers);
        $this->assertTrue($docker->inspectNamed(new AgentContainer($this->actorId)->name())->isEmpty());
    }

    public function test_a_terminal_driver_runs_in_a_pseudo_terminal_of_a_separate_session(): void
    {
        $docker = $this->dockerMock();

        $start = new DriverProcessOptions($this->actorId, 'claude', [
            '--model',
            'haiku',
            'Hello',
        ], '/projects/scratch', accountId: None::create());

        $this->app->make(DockerDriverLauncher::class)->startTerminal($start);

        $command = $docker->startedContainers[0]->command;

        $this->assertSame('EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr', end($command));
    }

    public function test_the_scratch_and_temporary_folders_are_lasting_volumes_of_the_actor_kept_across_containers(): void
    {
        $docker = $this->dockerMock();
        $launcher = $this->app->make(DockerDriverLauncher::class);

        $launcher->start(
            new DriverProcessOptions(
                $this->actorId,
                'claude',
                ['--print'],
                '/projects/scratch',
                accountId: None::create(),
            ),
        );

        $launcher->start(
            new DriverProcessOptions($this->actorId, 'claude', ['--print'], '/projects/site', accountId: None::create()),
        );

        foreach (['/projects/scratch', '/tmp'] as $folder) {
            $first = $this->mountAt($folder, $docker->startedContainers[0]);
            $second = $this->mountAt($folder, $docker->startedContainers[1]);

            $this->assertSame(MountType::Volume, $first->type);
            $this->assertFalse($first->isReadOnly);
            $this->assertSame($first->source->get(), $second->source->get());
        }

        $this->assertCount(2, $docker->volumes);
    }

    /**
     * The mount of the container at the path.
     */
    private function mountAt(string $target, ContainerStart $container): Mount
    {
        return array_find(
            $container->mounts,
            static fn (Mount $mount): bool => $mount->target === $target,
        ) ?? throw new LogicException('No mount there.');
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

        $start = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->app->make(DockerDriverLauncher::class)->start(
            $start->withDriverImage($this->receipt('sha256:chosen')),
        );

        $this->assertSame([], $docker->builtImages);
        $this->assertSame('sha256:chosen', $docker->startedContainers[0]->image);
    }

    public function test_a_receipt_whose_image_docker_no_longer_holds_is_refused(): void
    {
        $this->dockerMock();

        $start = new DriverProcessOptions(
            $this->actorId,
            'claude',
            ['--print'],
            '/projects/scratch',
            accountId: None::create(),
        );

        $this->assertThrows(
            fn () => $this->app->make(DockerDriverLauncher::class)->start(
                $start->withDriverImage($this->receipt('sha256:gone')),
            ),
            DriverStartRefused::class,
        );
    }

    /**
     * The receipt of an image on the mock Docker's machine.
     */
    private function receipt(string $imageDigest): DriverImageData
    {
        return DriverImageData::from([
            'selectionDigest' => 'selection-1',
            'providerDigest' => 'provider-1',
            'machine' => '00000000-0000-4000-8000-000000000001',
            'platform' => 'linux/arm64',
            'imageDigest' => $imageDigest,
            'proofDigest' => 'proof-1',
            'commands' => ['rg'],
        ]);
    }

    /**
     * @return SeenDocker
     */
    private function dockerMock(Option $onStart = new None()): SeenDocker
    {
        $docker = new SeenDocker($onStart);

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
