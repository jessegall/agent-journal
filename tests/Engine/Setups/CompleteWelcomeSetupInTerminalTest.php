<?php

declare(strict_types=1);

namespace Tests\Engine\Setups;

use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Listeners\CompleteWelcomeSetupInTerminal;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CompleteWelcomeSetupInTerminal::class)]
final class CompleteWelcomeSetupInTerminalTest extends EngineTestCase
{
    #[TestWith([DriverRunType::Terminal, SetupRunStatus::Completed])]
    #[TestWith([DriverRunType::Turn, SetupRunStatus::InProgress])]
    public function test_only_a_run_in_a_terminal_completes_the_open_setup(
        DriverRunType $type,
        SetupRunStatus $status,
    ): void {
        $actor = $this->actor();
        $step = RecordSetupProgressData::new(SetupRunChange::Step, 1);

        $this->dispatch(new RecordSetupProgressCommand(SetupRegistry::WELCOME, $step));

        $this->app->make(CompleteWelcomeSetupInTerminal::class)->handle(
            new DriverRunStarted('run', 'agent', 'subject', $type),
        );

        $run = SetupRun::query()->forActorAndSetup($actor->actorId(), SetupRegistry::WELCOME)->firstOrFail();

        $this->assertSame($status, $run->status);
    }
}
