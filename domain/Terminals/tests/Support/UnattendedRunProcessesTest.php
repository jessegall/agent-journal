<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Exceptions\ProcessRefused;
use Domain\Terminals\Support\UnattendedRunProcesses;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnattendedRunProcesses::class)]
final class UnattendedRunProcessesTest extends EngineTestCase
{
    use TakesStarts;

    public function test_an_agent_without_a_terminal_that_asks_for_permissions_starts_no_process(): void
    {
        [$key, $chat] = $this->waitingChat();

        $this->withToken($key)
            ->postJson('/terminal/starts/'.strtolower($chat->id), $this->takingOf($chat), $this->machineHeader())
            ->assertOk();

        $run = DriverRun::query()->findOrFail($chat->fresh()->driver_run_id);

        $this->domain(CurrentRun::class)->enter($run->asResource());

        $this->expectException(ProcessRefused::class);
        $this->expectExceptionMessage(__('terminals.prompts.process_needs_terminal'));

        $data = CreateBackgroundProcessData::new('file', 'touch x');

        $this->asActor($run->actor_id, fn (): mixed => $this->dispatch(new CreateBackgroundProcessCommand($data)));
    }
}
