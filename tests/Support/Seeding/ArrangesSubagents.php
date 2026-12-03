<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Data\StartedSubagentData;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Sessions\SessionTokenService;
use Carbon\CarbonImmutable;
use Tests\Support\Seeding\Exceptions\FixtureRefused;

/**
 * Jobs a parent delegated through agents_start, kept under the child's name: the owner's assignment is opened for the
 * parent's root once, and the child's session bound to the job is the child's start, so the child runs commands under
 * its name.
 */
trait ArrangesSubagents
{
    /**
     * @var array<string, string> each delegated job's id by its child's name
     */
    private array $jobIds = [];

    /**
     * The parent delegates the brief to a fresh child of the profile, as agents_start does, and the child's session
     * opens bound to the job once the start commits.
     */
    public function delegatedJob(string $parent, string $child, string $brief, string $profile = 'read-only-helper'): self
    {
        $root = $this->agentCalled($parent);

        if (SubagentAssignment::findLockedOpenOf($root->root_id) === null) {
            $deadline = CarbonImmutable::now()->addHour();
            SubagentAssignment::create($this->actorCalled('Owner'), $root, 'message-1', $deadline);
        }

        /** @var StartedSubagentData $started */
        $started = $this->runAs($parent, new StartSubagentCommand($profile, $child, $brief));
        $session = AgentSession::findLiveOfJob($started->jobId)
            ?? throw FixtureRefused::missingAlias('session', $child, $parent);

        $this->rememberAgent($child, Agent::findWithId($started->childId)->get());
        $token = $this->app->make(SessionTokenService::class)->newTokenFor($session);
        $this->starts[$child] = new StartedSession($session, $token);
        $this->startNames[$child][] = $child;
        $this->startAgents[$child] = $child;
        $this->jobIds[$child] = $started->jobId;

        return $this;
    }

    public function jobOf(string $child): SubagentJob
    {
        $jobId = $this->jobIds[$child] ?? throw FixtureRefused::missingAlias('job', $child, self::OWNER);

        return SubagentJob::query()->findOrFail($jobId);
    }
}
