<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\CheckPluginUpdate\CheckPluginUpdateCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Jobs\CheckPluginUpdate;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\InstallsGitPlugins;
use Domain\Plugins\Tests\Support\ListsIncludedPlugins;
use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckPluginUpdateCommand::class)]
final class CheckPluginUpdateTest extends EngineTestCase
{
    use InstallsGitPlugins;
    use ListsIncludedPlugins;
    use SeedsPluginPages;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->useSignedInOwner();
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

    public function test_an_owner_starts_one_look_for_a_newer_release_at_a_time(): void
    {
        $plugin = $this->installedGitPlugin('1.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $this->dispatch(new CheckPluginUpdateCommand($plugin->id));
        $this->dispatch(new CheckPluginUpdateCommand($plugin->id));

        Queue::assertPushed(CheckPluginUpdate::class, 1);
        $this->assertSame(PluginUpdateStatus::Checking, $plugin->refresh()->updateStatus()->get());
    }

    public function test_an_included_plugin_finds_its_newer_release_in_the_list(): void
    {
        $this->includes();

        $this->gitPrints([], $this->packageOutput('1.0.0', 'line-counter'));

        $release = $this->dispatch(
            new StagePluginReleaseCommand(StagePluginReleaseData::new(PluginSourceType::Shipped, 'line-counter')),
        );

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $newer = [
            ...self::LINE_COUNTER_ENTRY,
            'version' => '1.1.0',
            'revision' => 'v1.1.0',
        ];

        $this->includes([$newer]);
        $this->gitPrints([], $this->packageOutput('1.1.0', 'line-counter'));

        $this->dispatch(new CheckPluginUpdateCommand($release->pluginId));

        $plugin = Plugin::query()->findOrFail($release->pluginId);

        $this->assertSame(PluginUpdateStatus::Ready, $plugin->updateStatus()->get());
        $this->assertSame(['1.0.0', '1.1.0'], $plugin->releases()->orderBy('version')->pluck('version')->all());
    }

    public function test_a_plugin_of_a_folder_has_no_place_to_look(): void
    {
        $release = $this->stagedImport('1.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $this->dispatch(new CheckPluginUpdateCommand($release->pluginId));

        Queue::assertNothingPushed();
        $this->assertTrue(Plugin::query()->findOrFail($release->pluginId)->updateStatus()->isEmpty());
    }
}
