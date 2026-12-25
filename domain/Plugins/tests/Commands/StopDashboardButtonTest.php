<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\PressDashboardButton\PressDashboardButtonCommand;
use Domain\Plugins\Commands\StopDashboardButton\StopDashboardButtonCommand;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Jobs\RunDashboardTool;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(StopDashboardButtonCommand::class)]
final class StopDashboardButtonTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_what_a_stopped_tool_prints_is_not_kept(): void
    {
        $block = ['type' => 'button', 'label' => 'Explain', 'tool' => 'explain'];
        $choice = $this->choiceWithButtons([$block]);
        $key = DashboardButton::ofBlock($block)->key();

        Queue::fake();

        $this->dispatch(new PressDashboardButtonCommand($choice->pluginId, $choice->id, $key));
        $this->dispatch(new StopDashboardButtonCommand($choice->pluginId, $choice->id));
        $this->commandEnds(new ContainerResult(new Some(0), 'Too late'));
        $this->app->call([Queue::pushed(RunDashboardTool::class)->sole(), 'handle']);

        $this->assertSame([], $this->started);
        $this->assertNull($this->dashboardOf($choice)->pressed_button);
    }
}
