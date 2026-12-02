<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\SubagentReportService as SubagentReportServiceContract;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Values\SubagentOutcome;
use App\Events\Sessions\TurnWorkArrived;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentJob;
use App\Models\Agents\SubagentOrigin;
use App\Models\Inboxes\Inbox;
use App\Models\Inboxes\InboxMember;
use App\Models\Messages\Message;
use App\Sessions\Contracts\CurrentSession;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * What a child writes about its open job, from the session bound to that job alone: progress as replies to the brief,
 * and the one report that ends the job.
 */
final readonly class SubagentReportService implements SubagentReportServiceContract
{
    public function __construct(private CurrentSession $session, private Dispatcher $events) {}

    /**
     * Replies to the brief with the report and ends the job with it, under the job's lock; a second report is refused.
     *
     * @throws SubagentMessageRefused
     * @throws SubagentJobClosed
     */
    public function report(ActorReference $child, string $jobId, string $body): string
    {
        $job = SubagentJob::findLockedForUpdate($jobId);
        $this->assertNothingNestedOpen($job);
        $report = $this->reply($job, $child, $body);
        $job->settle(SubagentOutcome::reported($report->id), CarbonImmutable::now());

        return $report->id;
    }

    /**
     * Replies to the brief with progress, which leaves the job open.
     *
     * @throws SubagentMessageRefused
     * @throws SubagentJobClosed
     */
    public function progress(ActorReference $child, SubagentJob $job, string $body): string
    {
        return $this->reply(SubagentJob::findLockedForUpdate($job->id), $child, $body)->id;
    }

    /**
     * Replies to the brief from the parent with what it forgot or means, under the job's lock while the job is open, keeps
     * it as the job's turn work for the child and hands it to the child's running session.
     *
     * @throws SubagentMessageRefused
     * @throws SubagentJobClosed
     */
    public function clarify(ActorReference $parent, string $jobId, string $body): string
    {
        $job = SubagentJob::findLockedForUpdate($jobId);
        $this->assertIssuingParent($job, $parent);
        $job->assertOpen();

        $inbox = Inbox::findLockedById($job->inbox_id);
        $brief = Message::findWithId($job->brief_message_id);
        $message = Message::createForJob($inbox, $inbox->takeMessageNumber(), $parent, $body, $job->id, $brief);
        $key = SubagentOriginType::Clarification->keyForMessage($job->id, $message->id);
        SubagentOrigin::create($job, $key, SubagentOriginType::Clarification, $body, $job->issuing_session_id);
        $child = AgentSession::findLiveOfJob($job->id);

        if ($child !== null) {
            $this->events->dispatch(new TurnWorkArrived($job->child_agent_id, $child->id, $key, $body));
        }

        return $message->id;
    }

    /**
     * The open job the child works on in this inbox, or null when the inbox is no pair of its open jobs.
     */
    public function openJobOf(ActorReference $child, string $inboxId): SubagentJob|null
    {
        return SubagentJob::findOpenOfChildInInbox($child->id, $inboxId);
    }

    /**
     * Why nobody writes into this inbox any more: a child of it whose delegated work all ended; null when none of its
     * agents is one.
     */
    public function sendRefusalIn(string $inboxId): SubagentMessageRefused|null
    {
        foreach (InboxMember::resolveAttachedTo([$inboxId], Agent::class) as $member) {
            if (SubagentJob::isEndedChild($member->id)) {
                return SubagentMessageRefused::jobEnded($member->id);
            }
        }

        return null;
    }

    /**
     * @throws SubagentMessageRefused
     * @throws SubagentJobClosed
     */
    private function reply(SubagentJob $job, ActorReference $child, string $body): Message
    {
        $this->assertBoundChild($job, $child);
        $job->assertOpen();

        $inbox = Inbox::findLockedById($job->inbox_id);
        $number = $inbox->takeMessageNumber();

        $brief = Message::findWithId($job->brief_message_id);

        return Message::createForJob($inbox, $number, $child, $body, $job->id, $brief);
    }

    /**
     * A job reports only once every job delegated under it ended, so no result arrives after its report.
     *
     * @throws SubagentMessageRefused
     */
    private function assertNothingNestedOpen(SubagentJob $job): void
    {
        if (SubagentJob::hasOpenNestedIn($job->id)) {
            throw SubagentMessageRefused::nestedJobsOpen($job->id);
        }
    }

    /**
     * The parent writes about a job only from the session it delegated the job from.
     *
     * @throws SubagentMessageRefused
     */
    private function assertIssuingParent(SubagentJob $job, ActorReference $parent): void
    {
        $isIssuing = $job->parent_agent_id === $parent->id && $job->issuing_session_id === $this->session->sessionId();

        if (! $isIssuing) {
            throw SubagentMessageRefused::notYourJob($job->id);
        }
    }

    /**
     * @throws SubagentMessageRefused
     */
    private function assertBoundChild(SubagentJob $job, ActorReference $child): void
    {
        $session = AgentSession::findById($this->session->sessionId());

        $isBound = $job->child_agent_id === $child->id
            && $session->agent_id === $child->id
            && $session->subagent_job_id === $job->id;

        if (! $isBound) {
            throw SubagentMessageRefused::notBoundToJob($job->id);
        }
    }
}
