<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Jobs\FolderSearchStarter;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Collection;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderSearchStarter::class)]
final class FolderSearchTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RunsPluginChecks;
    use SeedsImportedReleases;

    private const string FOUND = '{"paths": ["app", "domain"], "exclude": ["**/tests"]}';

    private const string NOTHING = '{"paths": [], "exclude": []}';

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareProject(self::CAPTURED);
        $this->useImportFolders();
        $this->beforeApplicationDestroyed($this->forgetImportedReleases(...));

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);

        $this->app->forgetInstance(ShortLivedContainerRunner::class);
    }

    public function test_the_first_time_a_plugin_is_on_it_fills_in_the_folders_it_finds(): void
    {
        $choice = $this->switchedOnFinding(self::FOUND);

        $this->assertSame(['app', 'domain'], $choice->eligible_paths);
        $this->assertSame(['**/tests'], $choice->left_out_paths);
        $this->assertSame(['app/A.php', 'app/tests/ATest.php', 'web/c.ts'], $choice->fileList?->paths());
        $this->assertFalse($choice->isSearchingFolders());

        $search = $this->searches($choice)->sole();
        $started = array_last($this->docker->startedContainers);

        $this->assertSame(CheckRunState::Passed, $search->state);
        $this->assertSame([], $choice->root->checkRuns()->newestOfProject(self::PROJECT)->pluck('id')->all());
        $this->assertSame(['detect-folders', '--json'], $started->command);
    }

    public function test_folders_somebody_set_are_never_filled_in_again(): void
    {
        $choice = $this->switchedOnFinding(self::FOUND);

        $this->changeFolders($choice, ['web'], []);

        $choice = $choice->refresh();

        $this->dispatch(new SwitchPluginOffCommand($choice->plugin_id, self::PROJECT, $choice->grant_revision));

        $choice = $choice->refresh();

        $this->dispatch(new SwitchPluginOnCommand(
            $choice->plugin_id,
            $choice->release_id,
            self::PROJECT,
            $choice->grant_revision,
            new Some(self::CHECKOUT),
        ));

        $this->travel(2)->days();

        $queries = $this->queriesOn(
            'plugin_check_runs',
            fn () => $this->app->call([new FolderSearchStarter(), 'handle']),
        );

        $this->assertCount(1, $queries);

        $this->assertCount(1, $this->searches($choice));
        $this->assertSame(['web'], $choice->refresh()->eligible_paths);
    }

    public function test_a_search_that_finds_nothing_leaves_the_folders_open_and_is_done_again_hours_later(): void
    {
        $choice = $this->switchedOnFinding(self::NOTHING);

        $this->assertSame([[], []], [$choice->eligible_paths, $choice->left_out_paths]);
        $this->assertSame(PluginCheckRun::NO_FOLDERS, $this->searches($choice)->sole()->reason);

        $this->app->call([new FolderSearchStarter(), 'handle']);

        $this->assertCount(1, $this->searches($choice));

        $this->travel(7)->hours();

        $this->docker->containerOutputs = [...$this->docker->containerOutputs, self::captured(), self::FOUND];

        $this->app->call([new FolderSearchStarter(), 'handle']);

        $this->assertSame(['app', 'domain'], $choice->refresh()->eligible_paths);
    }

    public function test_a_check_gives_the_checker_the_folders_of_the_project_in_its_settings(): void
    {
        $choice = $this->switchedOnFinding(self::FOUND);
        $settings = base64_encode('{"paths": ["old"], "disable": {"sins": ["A"]}}');

        $this->docker->containerOutputs = [
            ...$this->docker->containerOutputs,
            "config\t{$settings}\n".self::captured(),
            '',
            '{}',
        ];

        $this->dispatch(new StartPluginCheckCommand($choice->plugin_id, self::PROJECT, RunReach::Project));

        $written = array_filter(
            $this->docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->environment->has('WRITE'),
        );

        $environment = array_first($written)->environment;

        $this->assertStringEndsWith('/.line-counter.json', $environment->valueOf('WRITE')->get());

        $this->assertSame(
            [
                'paths' => ['app', 'domain'],
                'disable' => ['sins' => ['A']],
                'exclude' => ['**/tests'],
            ],
            json_decode((string) base64_decode($environment->valueOf('TEXT')->get()), true),
        );
    }

    /**
     * What the snapshot container prints of a project with a test and a file outside the folders.
     */
    private static function captured(): string
    {
        return "head\tabc\nfile\tf00\t3\tapp/A.php\nfile\tf01\t3\tapp/tests/ATest.php\nfile\tf02\t3\tweb/c.ts\n"
            ."result\tcaptured\n";
    }

    /**
     * The plugin switched on for the first time, whose search prints the text.
     */
    private function switchedOnFinding(string $printed): ProjectPlugin
    {
        $this->docker->containerOutputs = [self::captured(), $printed];

        $release = $this->stagedImport('1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => [
                'image' => self::SCANNER,
                'command' => ['lines', 'scan', '{project}'],
                'key' => 'line-counter',
                'files' => ['**'],
                'settings' => '.line-counter.json',
                'detect' => ['detect-folders', '--json'],
                'detect_again' => ['detect-folders', '--fresh'],
                'detect_label' => 'Auto detect',
            ],
        ]);

        $plugin = Plugin::query()->findOrFail($this->switchOn($release));

        return $plugin->projectPlugins()->forProject(self::PROJECT)->firstOrFail();
    }

    /**
     * The searches for folders in the project.
     *
     * @param  ProjectPlugin  $choice
     * @return Collection<int, PluginCheckRun>
     */
    private function searches(ProjectPlugin $choice): Collection
    {
        return $choice->root->checkRuns()->forFolderSearch()->get()->toBase();
    }

    /**
     * Sets both lists as a user does.
     *
     * @param  ProjectPlugin  $choice
     * @param  list<string>  $checked
     * @param  list<string>  $leftOut
     */
    private function changeFolders(ProjectPlugin $choice, array $checked, array $leftOut): void
    {
        $data = UpdateProjectPluginSettingsData::new(
            [],
            $checked,
            CheckRuns::Manual,
            $choice->grant_revision,
            leftOutPaths: $leftOut,
        );

        $this->dispatch(new ChangeProjectPluginSettingsCommand($choice->plugin_id, $choice->id, $data));
    }
}
