<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\SendProgram\SendProgramCommand;
use Domain\Machines\Jobs\SendProgram;
use Domain\Machines\Tests\Concerns\RunsOlderProgram;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendProgramCommand::class)]
final class SendProgramTest extends EngineTestCase
{
    use RunsOlderProgram;

    public function test_an_older_machine_is_sent_the_program_the_journal_keeps(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $machine = $this->connectedMachine();
        $this->keepRelease();
        Queue::fake([SendProgram::class]);

        $this->dispatch(new SendProgramCommand($machine->id));

        Queue::assertPushed(SendProgram::class, static fn (SendProgram $job): bool => $job->machineId === $machine->id);
    }

    public function test_nothing_is_sent_without_a_kept_release(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $machine = $this->connectedMachine();
        Queue::fake([SendProgram::class]);

        $this->dispatch(new SendProgramCommand($machine->id));

        Queue::assertNothingPushed();
    }

    public function test_a_machine_that_is_up_to_date_is_sent_nothing(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $version = $this->keepRelease();
        Queue::fake([SendProgram::class]);

        $this->connectedMachine($version);

        Queue::assertNothingPushed();
    }

    public function test_an_older_machine_is_sent_the_program_as_it_connects(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $this->keepRelease();
        Queue::fake([SendProgram::class]);

        $this->connectedMachine();

        Queue::assertPushed(SendProgram::class, 1);
    }
}
