<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentStartRefused;
use App\Agents\Values\AdmittedSubagentPolicy;
use App\Inboxes\InboxAddresses;
use App\Inboxes\Values\InboxMembers;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentAssignment;
use App\Models\Agents\SubagentJob;
use App\Models\Agents\SubagentOrigin;
use App\Models\Agents\SubagentProfileReservation;
use App\Models\Messages\Message;
use App\Models\Projects\ProjectFolder;
use App\Profiles\Enums\InstancePolicy;
use App\Projects\Enums\WorkspaceMode;
use App\Sessions\Contracts\ProfileResolver;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Support\ActorReference;
use App\Values\DelegationPolicy;
use App\Values\ProfileKey;
use App\Values\ProfileSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Admits a delegated job while delegation is switched on, a nested one only while nesting is too, under its owner's open assignment and the limits its
 * session froze, then keeps the fresh read-only child, the pair's inbox, the brief and the job in the caller's
 * transaction.
 */
final readonly class SubagentAdmissionService
{
    public function __construct(
        private SessionPolicyReader $policies,
        private ProfileResolver $profiles,
        private PersonalInboxProvisioner $personalInboxes,
        private InboxAddresses $inboxes,
        #[Config('journal.agents.delegation')]
        private bool $isDelegationOn,
        #[Config('journal.agents.nested_delegation')]
        private bool $isNestingOn,
        #[Config('journal.agents.writing_delegation')]
        private bool $isWritingOn,
        #[Config('journal.agents.subagent_reuse')]
        private bool $isReuseOn,
        #[Config('journal.agents.single_profiles')]
        private bool $isSingleOn,
    ) {}

    /**
     * @throws SubagentStartRefused
     */
    public function admit(Agent $parent, AgentSession $issuing, StartSubagentCommand $command): SubagentJob
    {
        if (! $this->isDelegationOn) {
            throw SubagentStartRefused::delegationOff();
        }

        $rights = $this->policies->policyFor($issuing->id)->delegationRights();
        $profile = $this->profiles->snapshotFor(ProfileKey::from($command->profileKey));

        if (! $rights->permits($profile->key)) {
            throw SubagentStartRefused::profileNotDelegable($command->profileKey);
        }

        if ($parent->depth > 0 && ! $this->isNestingOn) {
            throw SubagentStartRefused::nestedNotAdmitted($parent->id);
        }

        // The parent's own job is locked open, so a cancel that drains its subtree and this start go one after the other.
        $authorizing = $issuing->subagent_job_id === null ? null : SubagentJob::findLockedForUpdate($issuing->subagent_job_id);
        $authorizing?->assertOpen();

        $now = CarbonImmutable::now();
        $assignment = $this->openAssignmentOf($parent, $now);
        $this->assertWithinLimits($parent, $assignment, $rights);
        $assignment->chargeBrief();

        $child = $command->reuseChildId === null
            ? $this->createChild($parent, $command->name, $profile)
            : $this->reusedChild($parent, $command->reuseChildId, $profile);

        $sender = ActorReference::of($parent);
        $pair = new InboxMembers([$sender, ActorReference::of($child)]);
        $inbox = $this->inboxes->open($pair, null);
        $number = $inbox->takeMessageNumber();
        $brief = Message::create($inbox, $number, $sender, $command->brief);

        $job = SubagentJob::create(
            $assignment,
            $issuing,
            $child,
            $inbox->id,
            $brief->id,
            new AdmittedSubagentPolicy(
                $profile->key->key,
                $profile->revision,
                $issuing->account_id,
                $issuing->driver_key,
                $command->model ?? $issuing->model,
                $command->effort ?? $issuing->effort,
                $profile->start->delegation,
            ),
            $this->deadlineOf($assignment, $rights, $now, $authorizing),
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
        if (! $this->isReuseOn) {
            throw SubagentStartRefused::reuseOff();
        }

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
        $isSingle = $this->isSingleOn && $profile->instances === InstancePolicy::Single;

        if ($isSingle && ! SubagentProfileReservation::create($job, $profile->key->key)) {
            throw SubagentStartRefused::profileInUse($profile->key->key);
        }
    }

    /**
     * A fresh child that reads the parent's workspace, or, while writing delegation is on and its profile changes
     * files, writes in a linked worktree of its own, so its changes land only on its own branch.
     *
     * @throws SubagentStartRefused when it would write in a project whose folder allows no worktrees
     */
    private function createChild(Agent $parent, string $name, ProfileSnapshot $profile): Agent
    {
        $child = Agent::createForParent($parent, $name, $profile->key->key);
        $writes = $this->isWritingOn && $profile->base->canChangeWorkspaceFiles();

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
}
