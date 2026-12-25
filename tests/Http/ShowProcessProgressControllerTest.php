<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Http\Controllers\ShowProcessProgressController;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShowProcessProgressController::class)]
final class ShowProcessProgressControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    public function test_a_page_reads_how_far_its_processes_are_again(): void
    {
        $processId = $this->printingProcessOf($this->ownedAgent());

        $this->getJson(route('processes.progress', ['processes' => [$processId]]))
            ->assertOk()
            ->assertExactJson(['progress' => [$processId => ['percentage' => 45, 'step' => 1]]]);
    }

    public function test_a_process_the_viewer_may_not_see_is_left_out_and_ids_are_needed(): void
    {
        $processId = $this->printingProcessOf($this->ownedAgent());

        $this->actor();

        $this->getJson(route('processes.progress', ['processes' => [$processId]]))
            ->assertOk()
            ->assertExactJson(['progress' => []]);

        $this->withExceptionHandling();

        $this->getJson(route('processes.progress'))->assertUnprocessable();
    }

    /**
     * An agent of the signed-in owner of the journal.
     */
    private function ownedAgent(): Actor
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        return $this->agentActor();
    }

    /**
     * Starts a process of the agent that prints how far it is, and gives its id.
     */
    private function printingProcessOf(Actor $agent): string
    {
        $processId = $this->backgroundProcessOf($agent, 'chat', 'judge', 'make');
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('outputOf')->andReturn(new Some("[ 12%] first\n[ 45%] second\n"));

        return $processId;
    }
}
