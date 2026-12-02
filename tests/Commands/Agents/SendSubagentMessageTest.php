<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\SendSubagentMessage\SendSubagentMessageCommand;
use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Models\SubagentOrigin;
use App\Messages\Models\Message;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A parent writes to the child of its open job what it forgot: the message replies to the brief and is kept as the child's
 * turn work; a job that ended refuses a late message, and an agent that did not delegate the job is refused.
 */
#[TestsCommand(SendSubagentMessageCommand::class)]
final class SendSubagentMessageTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
    }

    public function test_the_message_replies_to_the_brief_and_is_kept_as_the_childs_work(): void
    {
        $job = $this->journal->jobOf('Reader');

        $messageId = $this->journal->runAs('Lead', new SendSubagentMessageCommand($job->id, 'Only the app folder.'));
        $message = Message::findWithId($messageId);
        $origin = SubagentOrigin::findWithKey(SubagentOriginType::Clarification->keyForMessage($job->id, $messageId));

        $this->assertSame([$job->brief_message_id, $job->id], [$message->target_message_id, $message->subagent_job_id]);
        $this->assertInstanceOf(SubagentOrigin::class, $origin);
        $this->assertSame([SubagentOriginType::Clarification, $job->issuing_session_id], [$origin->origin_type, $origin->issuing_session_id]);
    }

    public function test_a_job_that_ended_refuses_a_late_message(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Lead', new StopSubagentCommand($job->id));

        $this->expectExceptionObject(SubagentJobClosed::forJob($job->id));

        $this->journal->runAs('Lead', new SendSubagentMessageCommand($job->id, 'Only the app folder.'));
    }

    public function test_an_agent_that_did_not_delegate_the_job_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');

        $this->expectExceptionObject(SubagentMessageRefused::notYourJob($job->id));

        $this->journal->runAs('Reader', new SendSubagentMessageCommand($job->id, 'Only the app folder.'));
    }
}
