<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Http\Controllers\ShowProcessProgressController;
use App\Http\Live\ProcessFollowers;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowProcessProgressController::class)]
final class ShowProcessProgressControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    public function test_a_page_reads_how_far_its_processes_are_and_the_memory_they_hold_again(): void
    {
        $processId = $this->printingProcessOf($this->ownedAgent());

        $this->getJson(route('processes.progress', ['processes' => [$processId]]))
            ->assertOk()
            ->assertExactJson([
                'progress' => [$processId => ['percentage' => 45, 'step' => 1]],
                'memory' => [$processId => ['words' => '1.2 GB', 'source' => __('core.process.memory.measured')]],
                'lines' => [],
            ]);
    }

    public function test_what_a_process_printed_comes_along_for_a_card_that_is_open(): void
    {
        $processId = $this->printingProcessOf($this->ownedAgent());
        $address = route('processes.progress', ['processes' => [$processId], 'open' => [$processId]]);

        $lines = $this->getJson($address)->assertOk()->json('lines');

        $this->assertSame([$processId], array_keys($lines));
        $this->assertStringContainsString('[ 45%] second', $lines[$processId]);

        $this->actor();

        $this->assertSame([$processId], array_keys($this->getJson($address)->assertOk()->json('lines')));
    }

    #[WritesRecords('a process that ended well, whose program only a machine ends')]
    public function test_one_that_ended_gives_what_it_printed_when_it_is_open_and_is_not_followed(): void
    {
        $processId = $this->backgroundProcessOf($this->ownedAgent(), 'chat', 'tests', 'make test');

        DB::table('processes')->where('id', $processId)->update([
            'status' => ProcessStatus::Finished->value,
            'exit_code' => 0,
            'output' => 'All passed',
        ]);

        $followers = $this->app->make(ProcessFollowers::class);
        $open = route('processes.progress', ['processes' => [$processId], 'open' => [$processId]]);
        $closed = route('processes.progress', ['processes' => [$processId]]);

        $this->getJson($open)->assertOk()->assertJsonPath("lines.{$processId}", 'All passed');
        $this->getJson($closed)->assertOk()->assertJsonPath('lines', []);

        $this->assertNotContains($processId, array_column($followers->all(), 'processId'));
    }

    public function test_a_second_user_sees_the_progress_of_a_process_and_ids_are_needed(): void
    {
        $processId = $this->printingProcessOf($this->ownedAgent());

        $this->actor();

        $this->getJson(route('processes.progress', ['processes' => [$processId]]))
            ->assertOk()
            ->assertJsonPath("progress.{$processId}.percentage", 45);

        $this->withExceptionHandling();

        $this->getJson(route('processes.progress'))->assertUnprocessable();
    }

    /**
     * An agent of the signed-in owner of the journal.
     */
    private function ownedAgent(): Actor
    {
        $owner = $this->actingOwner();

        return $this->agentActor();
    }

    /**
     * Starts a process of the agent that prints how far it is and holds memory, and gives its id.
     */
    private function printingProcessOf(Actor $agent): string
    {
        $processId = $this->backgroundProcessOf($agent, 'chat', 'judge', 'make');
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $memory = UsedMemoryData::from(['bytes' => 1200 * 1024 ** 2, 'isIncomplete' => false]);

        $launcher->shouldReceive('outputOf')->andReturn(new Some("[ 12%] first\n[ 45%] second\n"));
        $launcher->shouldReceive('usedMemoryOf')->andReturn(new Some($memory));

        return $processId;
    }
}
