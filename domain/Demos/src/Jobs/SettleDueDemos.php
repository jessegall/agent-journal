<?php

declare(strict_types=1);

namespace Domain\Demos\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Demos\Commands\FailDemoRun\FailDemoRunCommand;
use Domain\Demos\Commands\SettleDemo\SettleDemoCommand;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoContainers;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Throwable;

/**
 * Settles the demos whose deadline has passed, from one look on their deadlines.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class SettleDueDemos implements BusMessage, ShouldQueue
{
    private const int DUE_LIMIT = 20;

    /**
     * Settles them.
     */
    public function handle(CommandBus $commands, DemoContainers $containers): void
    {
        $due = Demo::query()->due(CarbonImmutable::now())->limit(self::DUE_LIMIT)->get();

        foreach ($due as $demo) {
            try {
                $this->settle($demo, $commands, $containers);
            } catch (Throwable $fault) {
                report($fault);
            }
        }
    }

    /**
     * Notes an app that ended, and settles the demo.
     */
    private function settle(Demo $demo, CommandBus $commands, DemoContainers $containers): void
    {
        if ($demo->isAnswering() && ! $containers->isRunning((string) $demo->app_container_id)) {
            $output = $containers->lastOutputOf((string) $demo->app_container_id);
            $data = DemoFailureData::new($demo->run_number, DemoFailure::AppExited, output: $output);

            $commands->dispatch(new FailDemoRunCommand($demo->id, $data));
        }

        $commands->dispatch(new SettleDemoCommand($demo->id));
    }
}
