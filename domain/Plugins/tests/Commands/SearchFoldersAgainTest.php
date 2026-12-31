<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\SearchFoldersAgain\SearchFoldersAgainCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Http\Support\PluginFolderReader;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchFoldersAgainCommand::class)]
final class SearchFoldersAgainTest extends EngineTestCase
{
    use RunsPluginChecks;
    use SeedsImportedReleases;

    private const string CAPTURED_FILES = "head\tabc\nfile\tf00\t3\tapp/A.php\nresult\tcaptured\n";

    private SeenDocker $docker;

    private ProjectPlugin $choice;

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

        $this->docker->containerOutputs = [self::CAPTURED_FILES, '{"paths": ["app"], "exclude": []}'];

        $this->app->instance(DockerService::class, $this->docker);

        $this->app->forgetInstance(ShortLivedContainerRunner::class);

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

        $this->choice = $plugin->projectPlugins()->forProject(self::PROJECT)->firstOrFail();
    }

    public function test_the_folders_the_plugin_finds_now_replace_those_a_user_set(): void
    {
        $data = UpdateProjectPluginSettingsData::new([], ['web'], CheckRuns::Manual, $this->choice->grant_revision);

        $this->dispatch(new ChangeProjectPluginSettingsCommand($this->choice->plugin_id, $this->choice->id, $data));

        $this->searchFinding('{"paths": ["src"], "exclude": ["**/tests"]}');

        $choice = $this->choice->refresh();

        $this->assertSame([['src'], ['**/tests']], [$choice->eligible_paths, $choice->left_out_paths]);
        $this->assertSame(['detect-folders', '--fresh'], array_last($this->docker->startedContainers)->command);
        $this->assertTrue($choice->folderSearchFailure()->isEmpty());
    }

    public function test_a_search_that_finds_nothing_keeps_the_folders_and_says_so_on_the_page(): void
    {
        $this->searchFinding('{"paths": [], "exclude": []}');

        $choice = $this->choice->refresh();
        $shown = $this->app->make(PluginFolderReader::class)->read($choice);

        $this->assertSame(['app'], $choice->eligible_paths);
        $this->assertTrue($shown->failure->isDefined());
        $this->assertSame('Auto detect', $shown->search->get()->label);
        $this->assertTrue($shown->search->get()->confirm->isDefined());
    }

    public function test_a_plugin_that_is_off_has_no_button(): void
    {
        $this->dispatch(
            new SwitchPluginOffCommand($this->choice->plugin_id, self::PROJECT, $this->choice->grant_revision),
        );

        $shown = $this->app->make(PluginFolderReader::class)->read($this->choice->refresh());

        $this->assertTrue($shown->search->isEmpty());
    }

    /**
     * Presses the button of the page, after which the command of the plugin prints the text.
     */
    private function searchFinding(string $printed): void
    {
        $this->travel(1)->minutes();

        $this->docker->containerOutputs = [...$this->docker->containerOutputs, self::CAPTURED_FILES, $printed];

        $button = $this->app->make(PluginFolderReader::class)->read($this->choice->refresh())->search->get();

        $this->post($button->href->get())->assertSessionHasNoErrors();
    }
}
