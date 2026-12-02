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
use App\Models\Messages\Message;
use App\Sessions\Contracts\ProfileResolver;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Support\ActorReference;
use App\Values\DelegationPolicy;
use App\Values\ProfileKey;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Admits a root's delegated job while delegation is switched on, under its owner's open assignment and the limits its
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

        if ($parent->depth > 0) {
            throw SubagentStartRefused::nestedNotAdmitted($parent->id);
        }

        $now = CarbonImmutable::now();
        $assignment = $this->openAssignmentOf($parent, $now);
        $this->assertWithinLimits($parent, $assignment, $rights);
        $assignment->chargeBrief();

        $child = $this->createChild($parent, $command->name, $profile->key->key);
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
            $this->deadlineOf($assignment, $rights, $now),
        );
        $brief->tagJob($job->id);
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
            'direct children' => [SubagentJob::countOpenOfParent($parent->id), $rights->directLimit],
            'children of the tree' => [SubagentJob::countOpenOfAssignment($assignment->id), $rights->treeLimit],
            'briefs' => [$assignment->starts_used, $rights->briefLimit],
        ];

        foreach ($counters as $counter => [$used, $limit]) {
            if ($used >= $limit) {
                throw SubagentStartRefused::limitReached($counter, $used, $limit);
            }
        }
    }

    private function createChild(Agent $parent, string $name, string $profileKey): Agent
    {
        $child = Agent::createForParent($parent, $name, $profileKey);

        foreach ($parent->currentWorkspace() as $workspace) {
            AgentCreation::grant($child, $workspace, ProjectAccess::ReadOnly);
        }

        $this->personalInboxes->provision(ActorReference::of($child), $child->name);

        return $child;
    }

    /**
     * The earlier of the job's own time and the assignment's absolute deadline.
     */
    private function deadlineOf(
        SubagentAssignment $assignment,
        DelegationPolicy $rights,
        CarbonImmutable $now,
    ): CarbonImmutable {
        $ownDeadline = $now->addMinutes($rights->jobMinutes);

        return $ownDeadline->isBefore($assignment->deadline_at) ? $ownDeadline : $assignment->deadline_at;
    }
}
