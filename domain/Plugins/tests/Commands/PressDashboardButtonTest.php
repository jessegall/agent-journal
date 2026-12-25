<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\PressDashboardButton\PressDashboardButtonCommand;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunDashboardTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(PressDashboardButtonCommand::class)]
final class PressDashboardButtonTest extends PluginPageTestCase
{
    use SeedsDashboards;

    private const array CHECK = ['type' => 'button', 'label' => 'Check again', 'tool' => 'check'];

    private const array EXPLAIN = [
        'type' => 'button',
        'label' => 'Explain',
        'tool' => 'explain',
        'fields' => ['rule' => 'twin'],
    ];

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->choice = $this->choiceWithButtons([self::CHECK, self::EXPLAIN]);

        Queue::fake();
    }

    public function test_a_tool_that_runs_as_a_check_starts_one_and_shows_it_with_stop(): void
    {
        $this->press(self::CHECK);

        $plugin = Plugin::query()->findOrFail($this->choice->pluginId);
        $run = $plugin->checkRuns()->latest('id')->firstOrFail();

        $this->assertSame($this->choice->projectId, $run->project_id);
        $this->assertSame(RunReach::Project, $run->reach);
        Queue::assertNotPushed(RunDashboardTool::class);

        $this->get($this->addressOf($this->choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.blocks.0.status', 'busy')
            ->whereNot('dashboard.blocks.0.stopHref', null)
            ->where('dashboard.blocks.1.status', 'rest')
            ->etc());

        $this->dispatch(new CancelPluginCheckCommand($this->choice->pluginId, $run->id));

        $this->get($this->addressOf($this->choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.blocks.0.status', 'rest')
            ->etc());
    }

    public function test_what_another_tool_prints_is_kept_as_text(): void
    {
        $this->press(self::EXPLAIN);
        $this->commandEnds(new ContainerResult(new Some(0), '<b>Same steps</b>'));
        $this->runTool();

        $this->assertSame(['sh', 'tools/explain.sh', '/tmp/input.json'], $this->started[0]->command);

        $this->get($this->addressOf($this->choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.blocks.1.status', 'done')
            ->where('dashboard.blocks.1.text', '<b>Same steps</b>')
            ->whereNot('dashboard.blocks.1.endedAt', null)
            ->etc());
    }

    public function test_a_tool_that_fails_says_why(): void
    {
        $this->press(self::EXPLAIN);
        $this->commandEnds(new ContainerResult(new Some(1), '', new Some('No such rule')));
        $this->runTool();

        $this->get($this->addressOf($this->choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.blocks.1.status', 'failed')
            ->where('dashboard.blocks.1.text', 'No such rule')
            ->etc());
    }

    public function test_one_tool_runs_at_a_time(): void
    {
        $this->press(self::EXPLAIN);

        $this->expectExceptionObject(PluginRefused::buttonBusy());

        $this->press(self::EXPLAIN);
    }

    public function test_fields_the_dashboard_does_not_give_press_nothing(): void
    {
        $this->expectExceptionObject(PluginRefused::buttonGone());

        $this->press([...self::EXPLAIN, 'fields' => ['rule' => 'another']]);
    }

    public function test_who_may_not_start_a_check_gets_no_button(): void
    {
        $this->signIn($this->newActor());

        $this->get($this->addressOf($this->choice))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.title', 'Overview')
            ->where('dashboard.blocks', [])
            ->etc());
    }

    public function test_who_may_not_start_a_check_cannot_press_one(): void
    {
        $member = $this->newActor();

        $this->expectExceptionObject(PluginRefused::notOwner());

        $this->asActor($member, fn () => $this->press(self::CHECK));
    }

    private function addressOf(ProjectPluginResource $choice): string
    {
        return route('plugins.dashboards.show', [$choice->projectId, $choice->pluginId]);
    }

    /**
     * Presses the button of the block.
     *
     * @param  array<string, mixed>  $block
     */
    private function press(array $block): void
    {
        $key = DashboardButton::ofBlock($block)->key();

        $this->dispatch(new PressDashboardButtonCommand($this->choice->pluginId, $this->choice->id, $key));
    }

    /**
     * Runs the job of the button that was pressed.
     */
    private function runTool(): void
    {
        $this->app->call([Queue::pushed(RunDashboardTool::class)->sole(), 'handle']);
    }
}
