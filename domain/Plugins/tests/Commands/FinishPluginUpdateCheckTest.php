<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Plugins\Commands\CheckPluginUpdate\CheckPluginUpdateCommand;
use Domain\Plugins\Commands\FinishPluginUpdateCheck\FinishPluginUpdateCheckCommand;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Jobs\CheckPluginUpdate;
use Domain\Plugins\Tests\Support\InstallsGitPlugins;
use Domain\Plugins\Tests\Support\SeedsPluginPages;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishPluginUpdateCheckCommand::class)]
final class FinishPluginUpdateCheckTest extends EngineTestCase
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

    public function test_a_look_ends_with_its_result_and_one_of_another_look_is_left_alone(): void
    {
        $plugin = $this->installedGitPlugin('1.0.0');

        Queue::fake([CheckPluginUpdate::class]);

        $this->dispatch(new CheckPluginUpdateCommand($plugin->id));

        $pluginId = new Some($plugin->id);
        $key = Queue::pushed(CheckPluginUpdate::class)->sole()->key;

        $this->dispatch(new FinishPluginUpdateCheckCommand('another', PluginUpdateStatus::Unreachable, $pluginId));
        $this->assertSame(PluginUpdateStatus::Checking, $plugin->refresh()->updateStatus()->get());

        $this->dispatch(new FinishPluginUpdateCheckCommand($key, PluginUpdateStatus::UpToDate, $pluginId));
        $this->assertSame(PluginUpdateStatus::UpToDate, $plugin->refresh()->updateStatus()->get());
    }
}
