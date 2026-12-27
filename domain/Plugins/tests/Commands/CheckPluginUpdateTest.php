<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\CheckPluginUpdate\CheckPluginUpdateCommand;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Jobs\CheckPluginUpdate;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\InstallsGitPlugins;
use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckPluginUpdateCommand::class)]
final class CheckPluginUpdateTest extends EngineTestCase
{
    use InstallsGitPlugins;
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

    public function test_a_plugin_of_a_folder_has_no_place_to_look(): void
    {
        $release = $this->stagedImport('1.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $this->dispatch(new CheckPluginUpdateCommand($release->pluginId));

        Queue::assertNothingPushed();
        $this->assertTrue(Plugin::query()->findOrFail($release->pluginId)->updateStatus()->isEmpty());
    }
}
