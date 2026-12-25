<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\SubagentMessageContents;
use Domain\Core\Agents\SubagentMessageFilters;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AssignSubagentCommand::class)]
final class AssignSubagentJobTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_brief_of_the_work_is_the_job(): void
    {
        [, $child, , $briefId] = $this->assignedFamily();

        $job = SubagentMessage::query()->sole();

        $this->assertSame(SubagentMessageType::Job, $job->type);
        $this->assertSame([$child->id, $briefId], [$job->agent_id, $job->message_id->get()]);

        $content = $this->domain(AgentsApi::class)->findSubagentMessages(
            SubagentMessageFilters::all()->only([$job->id]),
            $this->app->make(SubagentMessageContents::class),
        )[$job->id];

        $this->assertSame('Read the routes.', $content->text->get());
    }
}
