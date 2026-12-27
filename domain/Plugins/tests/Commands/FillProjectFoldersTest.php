<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\FillProjectFolders\FillProjectFoldersCommand;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(FillProjectFoldersCommand::class)]
final class FillProjectFoldersTest extends EngineTestCase
{
    use RunsPluginChecks;

    private ProjectPlugin $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();
    }

    public function test_it_sets_the_folders_nobody_set_and_leaves_the_grant_as_it_is(): void
    {
        $revision = $this->choice->grant_revision;

        $this->recordEvents();
        $this->fill(['.'], ['**/.next', '**/tests']);

        $this->assertSame([['.'], ['**/.next', '**/tests']], $this->folders());
        $this->assertSame($revision, $this->choice->refresh()->grant_revision);

        $this->assertRaised(
            ProjectPluginUpdated::class,
            fn (ProjectPluginUpdated $event): bool => $event->pluginId === $this->choice->plugin_id,
        );
    }

    public function test_the_folders_somebody_set_stay(): void
    {
        $data = UpdateProjectPluginSettingsData::new([], ['web'], CheckRuns::Manual, $this->choice->grant_revision);

        $this->dispatch(new ChangeProjectPluginSettingsCommand($this->choice->plugin_id, $this->choice->id, $data));
        $this->fill(['app'], ['**/tests']);

        $this->assertSame([['web'], []], $this->folders());
    }

    public function test_a_folder_outside_the_project_is_refused(): void
    {
        $this->assertThrows(fn () => $this->fill(['../other'], []), PluginRefused::class);

        $this->assertSame([[], []], $this->folders());
    }

    /**
     * Has the plugin fill in what it found.
     *
     * @param  list<string>  $checked
     * @param  list<string>  $leftOut
     */
    private function fill(array $checked, array $leftOut): void
    {
        $this->dispatch(
            new FillProjectFoldersCommand(
                $this->choice->plugin_id,
                $this->choice->id,
                $checked,
                $leftOut,
                CheckTrigger::Schedule,
            ),
        );
    }

    /**
     * The folders as they are kept: those that are checked and those that are left out.
     *
     * @return array{list<string>, list<string>}
     */
    private function folders(): array
    {
        $choice = $this->choice->refresh();

        return [$choice->eligible_paths, $choice->left_out_paths];
    }
}
