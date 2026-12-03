<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Data\AdmittedSubagentPolicy;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentStartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Agents\Models\SubagentOrigin;
use App\Agents\Models\SubagentProfileReservation;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\InboxAddresses;
use App\Messages\Models\Message;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Enums\InstancePolicy;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Models\ProjectFolder;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Contracts\SessionPolicyReader;
use Carbon\CarbonImmutable;

/**
 * Admits a delegated job while delegation is switched on, a nested one only while nesting is too, under its owner's open assignment and the limits its
 * session froze, then keeps the fresh read-only child, the pair's inbox, the brief and the job in the caller's
 * transaction.
 */
final readonly class SubagentAdmissionService
{
    public function __construct(
        private SessionPolicyReader $policies,
        private ProfileRepository $profiles,
        private PersonalInboxProvisioner $personalInboxes,
        private InboxAddresses $inboxes,
    ) {}

    /**
     * @throws SubagentStartRefused
     */
    public function admit(Agent $parent, AgentSession $issuing, StartSubagentCommand $command): SubagentJob
    {
        $rights = $this->policies->policyFor($issuing->id)->delegationRights();
        $profile = $this->profiles->snapshotFor(ProfileKey::fromString($command->profileKey));

        if (! $rights->permits($profile->key)) {
            throw SubagentStartRefused::profileNotDelegable($command->profileKey);
        }

        // The parent's own job is locked open, so a cancel that drains its subtree and this start go one after the other.
        $authorizing = $this->authorizing($issuing);
        $authorizing?->assertOpen();

        $now = CarbonImmutable::now();
        $assignment = $this->openAssignmentOf($parent, $now);
        $this->assertWithinLimits($parent, $assignment, $rights);
        $assignment->chargeBrief();

        $child = $this->child($command, $parent, $profile);

        $sender = ActorReference::of($parent);
        $pair = new InboxMembers([$sender, ActorReference::of($child)]);
        $inbox = $this->inboxes->open($pair, null);
        $number = $inbox->takeMessageNumber();
        $brief = Message::create($inbox, $number, $sender, $command->brief);

        $policy = new AdmittedSubagentPolicy(
            $profile->key->key,
            $profile->revision,
            $issuing->account_id,
            $issuing->driver_key,
            $command->model ?? $issuing->model,
            $command->effort ?? $issuing->effort,
            $profile->start->delegation,
        );

        $deadline = $this->deadlineOf($assignment, $rights, $now, $authorizing);

        $job = SubagentJob::create(
            $assignment,
            $issuing,
            $child,
            $inbox->id,
            $brief->id,
            $policy,
            $deadline,
        );

        $brief->tagJob($job->id);
        $this->assertProfileFree($job, $profile);
        $job->scheduleSessionStart($now->addMinute());
        $briefKey = SubagentOriginType::Brief->keyFor($job->id);
        SubagentOrigin::create($job, $briefKey, SubagentOriginType::Brief, $command->brief, $issuing->id);

        return $job;
    }

    /**
     * @throws SubagentStartRefused
     */
    private function openAssignmentOf(Agent $parent, CarbonImmutable $now): SubagentAssignment
    {
        $assignment = SubagentAssignment::findLockedOpenOf($parent->root_id);

        if ($assignment === null || ! $assignment->isOpenAt($now)) {
            throw SubagentStartRefused::noOpenAssignment($parent->root_id);
        }

        return $assignment;
    }

    /**
     * @throws SubagentStartRefused
     */
    private function assertWithinLimits(Agent $parent, SubagentAssignment $assignment, DelegationPolicy $rights): void
    {
        $counters = [
            'direct children' => [
                SubagentJob::countOpenOfParent($parent->id),
                $rights->directLimit,
            ],
            'children of the tree' => [
                SubagentJob::countOpenOfAssignment($assignment->id),
                $rights->treeLimit,
            ],
            'briefs' => [
                $assignment->starts_used,
                $rights->briefLimit,
            ],
        ];

        foreach ($counters as $counter => [$used, $limit]) {
            if ($used >= $limit) {
                throw SubagentStartRefused::limitReached($counter, $used, $limit);
            }
        }
    }

    /**
     * The parent's own idle child of the same reusable profile, all of whose jobs ended and were cleaned up, taking a
     * new job; its earlier jobs' messages stay in the pair's inbox, each tagged with its job.
     *
     * @throws SubagentStartRefused
     */
    private function reusedChild(Agent $parent, string $childId, ProfileSnapshot $profile): Agent
    {
        $child = Agent::findWithId($childId)->getOrThrow(SubagentStartRefused::notReusable($childId));

        $fits = $child->parent_agent_id === $parent->id
            && $child->profile_key === $profile->key->key
            && $profile->instances === InstancePolicy::Reusable
            && SubagentJob::isIdleChild($child->id)
            && AgentSession::findLiveOf($child->id) === null;

        if (! $fits) {
            throw SubagentStartRefused::notReusable($childId);
        }

        return $child;
    }

    /**
     * A profile that runs one at a time is held by this job until its child is cleaned up.
     *
     * @throws SubagentStartRefused when another job holds it
     */
    private function assertProfileFree(SubagentJob $job, ProfileSnapshot $profile): void
    {
        $isSingle = $profile->instances === InstancePolicy::Single;

        if ($isSingle && ! SubagentProfileReservation::create($job, $profile->key->key)) {
            throw SubagentStartRefused::profileInUse($profile->key->key);
        }
    }

    /**
     * A fresh child that reads the parent's workspace, or, when its profile changes files, writes in a linked worktree
     * of its own, so its changes land only on its own branch.
     *
     * @throws SubagentStartRefused when it would write in a project whose folder allows no worktrees
     */
    private function createChild(Agent $parent, string $name, ProfileSnapshot $profile): Agent
    {
        $child = Agent::createForParent($parent, $name, $profile->key->key);
        $writes = $profile->base->canChangeWorkspaceFiles();

        foreach ($parent->currentWorkspace() as $workspace) {
            if ($writes && ! ProjectFolder::hasWorktreesIn($workspace->projectId)) {
                throw SubagentStartRefused::noOwnBranch($workspace->projectId);
            }

            if ($writes) {
                AgentCreation::grant($child, $workspace->withMode(WorkspaceMode::Worktree), ProjectAccess::Writable);

                continue;
            }

            AgentCreation::grant($child, $workspace, ProjectAccess::ReadOnly);
        }

        $this->personalInboxes->provision(ActorReference::of($child), $child->name);

        return $child;
    }

    /**
     * The earliest of the job's own time, the assignment's absolute deadline and, for a nested job, the deadline of
     * the job its parent works on.
     */
    private function deadlineOf(
        SubagentAssignment $assignment,
        DelegationPolicy $rights,
        CarbonImmutable $now,
        SubagentJob|null $authorizing,
    ): CarbonImmutable {
        $deadlines = [
            $now->addMinutes($rights->jobMinutes),
            $assignment->deadline_at,
        ];

        if ($authorizing !== null) {
            $deadlines[] = $authorizing->deadline_at;
        }

        return min($deadlines);
    }

    private function authorizing(AgentSession $issuing): SubagentJob|null
    {
        if ($issuing->subagent_job_id === null) {
            return null;
        }

        return SubagentJob::findLockedForUpdate($issuing->subagent_job_id);
    }

    private function child(StartSubagentCommand $command, Agent $parent, ProfileSnapshot $profile): Agent
    {
        if ($command->reuseChildId === null) {
            return $this->createChild($parent, $command->name, $profile);
        }

        return $this->reusedChild($parent, $command->reuseChildId, $profile);
    }
}
