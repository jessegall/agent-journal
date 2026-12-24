<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Records\RecordReference;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\JournalWorkEnded;
use App\Engine\Shell\Listeners\EndJournalProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Override;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(EndJournalProcess::class)]
final class EndJournalProcessTest extends AgentContainerTestCase
{
    public function test_work_that_ends_stops_only_its_own_process_that_waits_in_the_line(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();
        $this->startProcess('npm test');

        $this->putInLine('first');
        $this->putInLine('second');

        event($this->endOf('first'));

        $this->assertSame(ProcessStatus::Running, $this->statusOf('npm test'));
        $this->assertSame(ProcessStatus::Stopped, $this->statusOf('first'));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf('second'));
    }

    public function test_a_second_end_of_the_same_work_changes_nothing(): void
    {
        $this->putInLine('first');

        $ended = Process::query()->sole()->getAttributes();

        event($this->endOf('first'));

        $this->assertSame($ended, Process::query()->sole()->getAttributes());
    }

    /**
     * Puts work with the name as its record and command in the line.
     */
    private function putInLine(string $name): void
    {
        $data = CreateJournalProcessData::new($this->workOf($name), $this->actor()->actorId(), $name, $name);

        $this->dispatch(new CreateJournalProcessCommand($data));
    }

    /**
     * The event a domain sends when its work ended.
     */
    private function endOf(string $name): JournalWorkEnded
    {
        return new readonly class($this->workOf($name)) implements JournalWorkEnded
        {
            public function __construct(private RecordReference $work) {}

            /**
             * {@inheritDoc}
             */
            #[Override]
            public function endedWork(): RecordReference
            {
                return $this->work;
            }
        };
    }

    private function workOf(string $name): RecordReference
    {
        return RecordReference::to(Process::class, $name);
    }

    private function statusOf(string $command): ProcessStatus
    {
        return Process::query()->where('command', $command)->sole()->status;
    }
}
