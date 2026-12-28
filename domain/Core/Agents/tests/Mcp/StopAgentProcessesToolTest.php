<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Shell\Models\Process;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Mcp\Tools\StopAgentProcessesTool;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopAgentProcessesTool::class)]
final class StopAgentProcessesToolTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([DeliverMessage::class, DeliverNotice::class]);
    }

    public function test_an_agent_stops_its_own_processes_when_it_names_no_agent(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $parentsId = $this->backgroundProcessOf($parent, self::INBOX_ID, 'the build', 'npm run build');
        $childsId = $this->backgroundProcessOf($child, self::INBOX_ID, 'tests', 'npm test');

        $this->asActor($parent, fn () => JournalServer::tool(StopAgentProcessesTool::class, [])
            ->assertHasNoErrors()
            ->assertSee((string) Process::query()->findOrFail($parentsId)->number->get())
            ->assertSee('the build'));

        $this->assertFalse(Process::query()->findOrFail($parentsId)->status->isPending());
        $this->assertTrue(Process::query()->findOrFail($childsId)->status->isPending());
    }

    public function test_it_stops_those_of_an_agent_below_and_says_when_there_are_none(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $processId = $this->backgroundProcessOf($child, self::INBOX_ID, 'tests', 'npm test');
        $stop = fn () => JournalServer::tool(StopAgentProcessesTool::class, ['agent' => $child->id]);

        $this->asActor($parent, static fn () => $stop()->assertHasNoErrors()->assertSee('tests'));

        $this->assertFalse(Process::query()->findOrFail($processId)->status->isPending());

        Queue::assertPushed(DeliverMessage::class);

        $this->asActor($parent, static fn () => $stop()
            ->assertHasNoErrors()
            ->assertSee(__('agents.mcp.tools.stop_agent_processes.none')));
    }

    public function test_the_processes_of_an_agent_above_are_refused(): void
    {
        [$parent, $child] = $this->assignedFamily();

        $this->asActor($child, fn () => JournalServer::tool(StopAgentProcessesTool::class, ['agent' => $parent->id])
            ->assertHasErrors([AgentRefused::stopOfProcesses($parent->name)->getMessage()]));
    }
}
