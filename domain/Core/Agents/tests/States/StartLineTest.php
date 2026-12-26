<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\StartLine;
use App\Engine\States\WalkResult;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Overview\OverviewLineWriter;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * An agent finds nothing in its context at the start of a session but the line that sends it to its overview.
 */
#[EngineTest(StartLine::class)]
final class StartLineTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_session_starts_with_one_line_whatever_the_domains_hold_for_the_agent(): void
    {
        Queue::fake([StartWithNotice::class]);

        [$parent, $child] = $this->assignedFamily();

        new WriteShippedSkills()->handle($this->app->make(ShippedSkillWriter::class));

        foreach ([$parent, $child] as $agent) {
            $this->fill($agent);

            $line = $this->app->make(OverviewLineWriter::class)->lineFor($agent->actorId());

            $this->assertSame($line, $this->sessionStartOf($agent)->context->get());
        }
    }

    public function test_only_codex_reads_how_to_get_the_overview_whole(): void
    {
        $this->actor();

        $lines = $this->app->make(OverviewLineWriter::class);

        $this->assertStringContainsString('max_output_tokens', $lines->lineFor($this->agentActor()->actorId()));
        $this->assertStringContainsString('max_output_tokens', $lines->refusalFor($this->agentActor()->actorId()));
        $this->assertStringNotContainsString('max_output_tokens', $lines->lineFor($this->terminalAgent()->actorId()));
    }

    public function test_any_other_line_at_a_start_is_left_out(): void
    {
        $result = new WalkResult();

        $result->addContext('A long list of a domain.');
        $result->addStartLine('Read your overview.');

        $this->assertSame(['A long list of a domain.'], $result->keepStartLine());
        $this->assertSame('Read your overview.', $result->response()->context->get());
    }

    /**
     * Gives the agent something in every domain that could speak to it.
     */
    private function fill(Actor $agent): void
    {
        $notice = HoldAgentNoticeData::new('test', 'Something changed.');
        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $notice));

        $task = $this->asActor($agent, function (): TaskResource {
            $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new('Ask before a push.', weight: 5)));

            $data = CreateTaskData::new(title: 'Paint the fence', brief: 'Green.');

            return $this->dispatch(new CreateTaskCommand($data));
        });

        $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Use two coats.', "task:{$task->id}")));
    }
}
