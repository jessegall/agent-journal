<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordProcessWait\RecordProcessWaitCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStage;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessWaitChanged;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessSupervisor;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordProcessWaitCommand::class)]
final class RecordProcessWaitTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    public function test_the_time_it_waited_elsewhere_does_not_count_however_often_it_waits(): void
    {
        $this->freezeSecond();

        $processId = $this->startedProcess();

        $this->travel(10)->seconds();
        $this->recordEvents();

        $this->wait($processId, true);
        $this->travel(20)->minutes();

        $this->assertRaised(ProcessWaitChanged::class);
        $this->assertSame([ProcessStage::Waiting, 10_000], $this->stageAndElapsedOf($processId));
        $this->assertSame(0, $this->processOf($processId)->minutesRunning());

        $this->wait($processId, false);
        $this->travel(20)->seconds();

        $this->assertFalse($this->processOf($processId)->review()->isDue(15));
        $this->assertSame([ProcessStage::Running, 30_000], $this->stageAndElapsedOf($processId));

        $this->wait($processId, true);
        $this->travel(5)->minutes();

        $this->assertSame([ProcessStage::Waiting, 30_000], $this->stageAndElapsedOf($processId));

        $this->wait($processId, false);
        $this->travel(5)->seconds();
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));
        $this->travel(1)->hours();

        $this->assertSame([ProcessStage::Finished, 35_000], $this->stageAndElapsedOf($processId));
    }

    public function test_one_that_ends_while_it_waits_counts_only_its_work(): void
    {
        $this->freezeSecond();

        $processId = $this->startedProcess();

        $this->travel(10)->seconds();
        $this->wait($processId, true);
        $this->travel(1)->minutes();

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0)));

        $this->assertFalse($this->processOf($processId)->isWaiting());
        $this->assertSame([ProcessStage::Finished, 10_000], $this->stageAndElapsedOf($processId));
    }

    public function test_one_that_waits_is_asked_about_only_once_an_hour(): void
    {
        $this->freezeSecond();

        $id = $this->startedProcess(isExternal: false);

        $this->wait($id, true);

        $this->travel(40)->minutes();
        $this->supervise();

        $this->assertFalse($this->processOf($id)->review()->isRequested());

        $this->travel(25)->minutes();
        $this->supervise();

        $this->assertTrue($this->processOf($id)->review()->isRequested());
    }

    /**
     * @return void
     */
    private function supervise(): void
    {
        $this->app->call([$this->app->make(ProcessSupervisor::class), '__invoke']);
    }

    /**
     * The id of a process of an agent, external or not, which its runner reported started.
     */
    private function startedProcess(bool $isExternal = true): string
    {
        Queue::fake([DeliverNotice::class]);

        $this->actingOwner();

        $data = CreateBackgroundProcessData::new('tests elsewhere', 'make', isExternal: $isExternal);
        $segmentId = $this->startInBackground($this->agentActor(), 'chat', $data);
        $signal = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, microtime(true));

        $this->dispatch(new RecordShellSegmentSignalCommand($segmentId, $signal));

        return $segmentId;
    }

    /**
     * @param  string  $id
     * @param  bool  $isWaiting
     * @return void
     */
    private function wait(string $id, bool $isWaiting): void
    {
        $this->dispatch(new RecordProcessWaitCommand($id, $isWaiting));
    }

    /**
     * @param  string  $id
     * @return Process
     */
    private function processOf(string $id): Process
    {
        return Process::query()->findOrFail($id);
    }

    /**
     * How far the process is, and how long it counts as having run.
     *
     * @param  string  $id
     * @return array{ProcessStage, int}
     */
    private function stageAndElapsedOf(string $id): array
    {
        $observation = $this->app->make(ProcessReader::class)->observationOf($this->processOf($id));

        return [$observation->stage(), $observation->elapsedMs(now())];
    }
}
