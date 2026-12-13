<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\DockProcess\DockProcessCommand;
use Domain\Chat\Jobs\DockLongProcess;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

#[Tests(DockProcessCommand::class)]
final class DockProcessTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_background_command_is_docked_at_once(): void
    {
        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'call-1');

        DB::table('processes')->where('id', $processId)->update(['name' => 'server']);

        $this->dispatch(new DockProcessCommand($processId, $chatId));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_command_still_running_after_five_seconds_is_docked(): void
    {
        Queue::fake();

        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'call-2');

        $this->dispatch(new DockProcessCommand($processId, $chatId));
        $this->travel(5)->seconds();
        $this->runQueued();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_command_that_ended_after_four_seconds_is_not_docked(): void
    {
        Queue::fake();

        $chatId = $this->dockChat();
        $processId = $this->commandIn($chatId, 'call-3');

        $this->dispatch(new DockProcessCommand($processId, $chatId));

        $this->travel(4)->seconds();

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 0,
        ])));

        $this->travel(1)->seconds();
        $this->runQueued();

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * Runs the queued dock checks, which the queue holds for five seconds.
     */
    private function runQueued(): void
    {
        foreach (Queue::pushed(DockLongProcess::class) as $job) {
            $this->assertSame(DockLongProcess::SECONDS, $job->delay);

            $this->app->call($job->handle(...));
        }
    }
}
