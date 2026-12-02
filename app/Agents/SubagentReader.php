<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\SubagentWorkEvidence;
use App\Agents\Data\StartableProfileData;
use App\Agents\Data\SubagentActivityData;
use App\Agents\Data\SubagentBranchData;
use App\Agents\Data\SubagentCursorData;
use App\Agents\Data\SubagentDetailData;
use App\Agents\Data\SubagentEvidenceData;
use App\Agents\Data\SubagentSummaryData;
use App\Agents\Enums\SubagentStatus;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Agents\Values\SubagentPosition;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Agents\AgentToolCall;
use App\Models\Agents\SubagentJob;
use App\Models\Messages\Message;
use App\Models\Profiles\Profile;
use App\Models\Sessions\SessionTurn;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\TurnStatus;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use JsonException;

/**
 * Reads a root's tree of delegated jobs for one viewer, never past the root it was handed: a parent's children a page
 * at a time, one job's messages and times, and the tool calls its child made during it. Reading acknowledges nothing.
 */
final readonly class SubagentReader
{
    /**
     * The most children one branch page holds.
     */
    public const int PAGE_LIMIT = 20;

    /**
     * The most messages and turns one job's detail reads.
     */
    private const int DETAIL_LIMIT = 200;

    /**
     * @param  iterable<SubagentWorkEvidence>  $evidence
     */
    public function __construct(
        private Encrypter $encrypter,
        #[Tag(SubagentWorkEvidence::TAG)]
        private iterable $evidence,
        private SessionPolicyReader $policies,
    ) {}

    /**
     * The current profiles the session's frozen delegation rights let it start a subagent of, by key; admission still
     * decides each start.
     *
     * @return list<StartableProfileData>
     */
    public function startableProfiles(string $sessionId): array
    {
        $rights = $this->policies->policyFor($sessionId)->delegationRights();

        return array_map(
            fn (Profile $profile) => StartableProfileData::from([
                'key' => $profile->key,
                'label' => $profile->label,
                'description' => $profile->description,
            ]),
            Profile::findCurrentWithKeys($rights->profiles),
        );
    }

    /**
     * A page of the children the parent delegated to in the root's tree, oldest first; a cursor made for another
     * viewer, root or parent is refused.
     *
     * @throws SubagentReadRefused
     */
    public function branch(
        ActorReference $viewer,
        string $rootId,
        string $parentId,
        string|null $cursor,
    ): SubagentBranchData {
        $root = Agent::findExisting($rootId);
        $after = $cursor === null ? SubagentPosition::start() : $this->positionOf($cursor, $viewer, $root, $parentId);
        $jobs = SubagentJob::findPageOfParent($root->id, $parentId, $after, self::PAGE_LIMIT + 1);
        $page = array_slice($jobs, 0, self::PAGE_LIMIT);
        $children = array_map($this->summaryOf(...), $page);
        $hasMore = count($jobs) > self::PAGE_LIMIT && $page !== [];

        return SubagentBranchData::from([
            'parentId' => $parentId,
            'children' => $children,
            'badge' => SubagentStatus::badgeOf(array_map(fn (SubagentSummaryData $child) => $child->status, $children)),
            'nextCursor' => $hasMore ? $this->cursorAfter($page[count($page) - 1], $viewer, $root, $parentId) : null,
        ]);
    }

    /**
     * A page of the jobs the agent itself delegated, oldest first, read again for the agent on every page under its
     * own root, so a cursor of another agent or tree is refused.
     *
     * @throws SubagentReadRefused
     */
    public function ownBranch(string $parentId, string|null $cursor): SubagentBranchData
    {
        $parent = Agent::findExisting($parentId);

        return $this->branch(ActorReference::of($parent), $parent->root_id, $parent->id, $cursor);
    }

    /**
     * @return list<SubagentEvidenceData>
     */
    private function evidenceOf(SubagentJob $job): array
    {
        $evidence = [];

        foreach ($this->evidence as $source) {
            $evidence = [
                ...$evidence,
                ...$source->evidenceOf($job),
            ];
        }

        return $evidence;
    }

    /**
     * One job of the root's tree: its messages, brief first, its times and why it ended.
     *
     * @throws SubagentReadRefused
     */
    public function detail(Agent $root, string $jobId): SubagentDetailData
    {
        $job = $this->jobInTree($root, $jobId);
        $until = $job->settled_at ?? CarbonImmutable::now();

        return SubagentDetailData::from([
            'summary' => $this->summaryOf($job),
            'messages' => Message::findOfJob($job->id, self::DETAIL_LIMIT),
            'reason' => $job->reason,
            'deadline' => $job->deadline_at,
            'wallSeconds' => (int) $job->created_at->diffInSeconds($until),
            'runSeconds' => $this->runSecondsOf($job, $until),
            'isBillingObserved' => false,
            'evidence' => $this->evidenceOf($job),
        ]);
    }

    /**
     * The tool calls the job's child made while the job ran; a child the viewer may not see has no log to read.
     *
     * @throws SubagentReadRefused
     */
    public function activity(Agent $root, string $jobId): SubagentActivityData
    {
        $job = $this->jobInTree($root, $jobId);
        $child = Agent::findWithId($job->child_agent_id)->getOrThrow(SubagentReadRefused::outsideTree($job->id));

        $calls = AgentToolCall::findNewestOfDuring(
            ActorReference::of($child),
            $job->created_at,
            $job->settled_at ?? CarbonImmutable::now(),
        );

        return SubagentActivityData::from(['jobId' => $job->id, 'calls' => $calls]);
    }

    private function summaryOf(SubagentJob $job): SubagentSummaryData
    {
        $child = Agent::findWithId($job->child_agent_id)->getOrThrow(SubagentReadRefused::outsideTree($job->id));

        return SubagentSummaryData::from([
            'jobId' => $job->id,
            'childId' => $child->id,
            'childName' => $child->name,
            'status' => $this->statusOf($job),
            'descendantCount' => SubagentJob::countOfParent($child->id),
            'workingDescendantCount' => SubagentJob::countOpenOfParent($child->id),
            'startedAt' => $job->created_at,
        ]);
    }

    private function statusOf(SubagentJob $job): SubagentStatus
    {
        if ($job->outcome !== null) {
            return SubagentStatus::ofOutcome($job->outcome);
        }

        $session = AgentSession::findLiveOfJob($job->id);

        return match (true) {
            $session === null => SubagentStatus::Starting,
            $session->turn_status === TurnStatus::Idle => SubagentStatus::Waiting,
            default => SubagentStatus::Working,
        };
    }

    /**
     * The seconds the child's turns ran within the job, each moment counted once however its turns overlap.
     */
    private function runSecondsOf(SubagentJob $job, CarbonImmutable $until): int
    {
        $turns = SessionTurn::findOfSessions(AgentSession::resolveIdsOfJob($job->id), self::DETAIL_LIMIT);
        $seconds = 0;
        $covered = $job->created_at;

        foreach ($turns as $turn) {
            $start = max($turn->created_at ?? $job->created_at, $covered);
            $end = min($turn->status->isLive() ? $until : ($turn->updated_at ?? $until), $until);

            if ($end->isAfter($start)) {
                $seconds += (int) $start->diffInSeconds($end);
                $covered = $end;
            }
        }

        return $seconds;
    }

    /**
     * @throws SubagentReadRefused
     */
    private function jobInTree(Agent $root, string $jobId): SubagentJob
    {
        $job = SubagentJob::findWithId($jobId);

        if (! SubagentJob::isInTreeOf($job->id, $root->id)) {
            throw SubagentReadRefused::outsideTree($jobId);
        }

        return $job;
    }

    private function cursorAfter(SubagentJob $job, ActorReference $viewer, Agent $root, string $parentId): string
    {
        return $this->encrypter->encryptString(SubagentCursorData::after($job, $viewer, $root, $parentId)->toJson());
    }

    /**
     * @throws SubagentReadRefused
     */
    private function positionOf(string $cursor, ActorReference $viewer, Agent $root, string $parentId): SubagentPosition
    {
        try {
            $fields = SubagentCursorData::from(
                json_decode($this->encrypter->decryptString($cursor), true, 4, JSON_THROW_ON_ERROR),
            );
        } catch (DecryptException|JsonException $unreadable) {
            throw SubagentReadRefused::foreignCursor($unreadable);
        }

        if (! $fields->isFor($viewer, $root, $parentId)) {
            throw SubagentReadRefused::foreignCursor();
        }

        return $fields->position();
    }
}
