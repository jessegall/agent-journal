<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockableProcess;
use Domain\Chat\Jobs\CloseRecordDockLater;
use Domain\Chat\Listeners\ExpireEndedProcessDock;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

#[ListenerTest(ExpireEndedProcessDock::class)]
final class ExpireEndedProcessDockTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_that_ended_well_has_its_card_closed_after_the_wait(): void
    {
        Queue::fake();

        $processId = $this->dockedProcess();

        $this->finish($processId, 0);

        Queue::assertPushed(CloseRecordDockLater::class, static fn (CloseRecordDockLater $job): bool => $job->delay === DockableProcess::SECONDS);
    }

    public function test_a_command_that_failed_keeps_its_card(): void
    {
        Queue::fake();

        $processId = $this->dockedProcess();

        $this->finish($processId, 2);

        Queue::assertNotPushed(CloseRecordDockLater::class);
    }

    public function test_a_command_with_no_open_card_closes_nothing(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();
        $processId = $this->commandIn($chatId, 'call-1');

        $this->finish($processId, 0);

        Queue::assertNotPushed(CloseRecordDockLater::class);
    }

    /**
     * A named command of a chat, whose card is docked.
     */
    private function dockedProcess(): string
    {
        $chatId = $this->workingChat();
        $processId = $this->commandIn($chatId, 'call-1');

        DB::table('processes')->where('id', $processId)->update(['name' => 'server']);

        $this->dispatch(new DockRecordCommand($chatId, new DockableProcess($processId)));

        return $processId;
    }

    /**
     * Ends the command with the exit code.
     */
    private function finish(string $processId, int $exitCode): void
    {
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => $exitCode,
        ])));
    }
}
