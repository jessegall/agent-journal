<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Overview\ShortList;
use App\Engine\Shell\Overview\ProcessOverviewSection;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessOverviewSection::class)]
final class ProcessOverviewSectionTest extends EngineTestCase
{
    use CopiesRecords;
    use SeedsAccounts;
    use SeedsInbox;
    use StartsBackgroundProcesses;

    public function test_an_agent_reads_its_processes_until_they_end(): void
    {
        Queue::fake();

        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $processId = $this->backgroundProcessOf($agent, $inboxId, 'Frontend tests', 'npm test');
        $section = $this->app->make(ProcessOverviewSection::class);

        [$line] = $section->linesFor($agent);

        $this->assertStringContainsString('Frontend tests', $line);
        $this->assertStringContainsString($processId, $line);
        $this->assertSame([], $section->linesFor($this->actor()));

        $this->finishProcess($processId, 0);

        $this->assertSame([], $section->linesFor($agent));
    }

    public function test_the_first_processes_are_named_and_the_others_counted(): void
    {
        Queue::fake();

        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $processId = $this->backgroundProcessOf($agent, $inboxId, 'Frontend tests', 'npm test');
        $section = $this->app->make(ProcessOverviewSection::class);

        $this->copyRecord('processes', $processId, ShortList::LIMIT - 1, ['tool_call_id']);
        $this->assertCount(ShortList::LIMIT, $section->linesFor($agent));

        $this->copyRecord('processes', $processId, 1, ['tool_call_id']);

        $lines = $section->linesFor($agent);

        $this->assertCount(ShortList::LIMIT + 1, $lines);
        $this->assertSame(trans_choice('core.overview.processes_left_out', 1), array_last($lines));
    }
}
