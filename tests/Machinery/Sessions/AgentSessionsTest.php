<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Data\AdmittedSubagentPolicy;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ProfileRevision;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Data\StartPolicy;
use App\Sessions\Data\SubagentJobBinding;
use App\Sessions\Models\SessionPolicy;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A session starts pinned to its profile's current revision with that revision's policy frozen before its stack opens,
 * so the stack reads the same profile a restart reads; a retired revision starts no session.
 */
#[TestsMachinery(AgentSessions::class)]
final class AgentSessionsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_start_freezes_its_profile_revisions_policy(): void
    {
        $session = $this->journal->owner()->createAgent('Main')->latestSession()->sole();
        $current = ProfileRevision::findCurrentOf($this->journal->profileCalled(ProfileKey::fromString('agent')))->revision;

        $policy = $this->app->make(SessionPolicyReader::class)->policyFor($session->id);

        $this->assertSame(['agent', $current], [$policy->profileKey, $policy->profileRevision]);
    }

    public function test_a_new_start_freezes_its_delegation_and_an_older_policy_keeps_its_fingerprint(): void
    {
        $session = $this->journal->owner()->createAgent('Main')->latestSession()->sole();
        $frozen = SessionPolicy::query()->where('session_id', $session->id)->sole();
        $policy = $frozen->policy;
        $older = new StartPolicy(
            $policy->access,
            $policy->stopConditions,
            $policy->execution,
            $policy->profileKey,
            $policy->profileRevision,
            $policy->configurationDigest,
        );
        SessionPolicy::query()->where('session_id', $session->id)
            ->update(['delegation_policy' => null, 'policy_digest' => $older->digest()]);
        $historical = SessionPolicy::query()->where('session_id', $session->id)->sole();

        $this->assertSame([$frozen->policy_digest, false], [$frozen->policy->digest(), $frozen->policy->delegationRights()->isDisabled()]);
        $this->assertSame([$historical->policy_digest, true], [$historical->policy->digest(), $historical->policy->delegationRights()->isDisabled()]);
        $this->assertNotSame($frozen->policy_digest, $historical->policy_digest);
    }

    public function test_a_start_freezes_the_delegation_its_profile_allows(): void
    {
        $lead = TestProposals::profile(
            'lead',
            ProfileBase::agent(),
            delegation: new DelegationPolicy(['journal-researcher'], directLimit: 2),
        );
        $this->journal->owner()->activatedProfile(TestProposals::of($lead));
        $session = $this->journal->createAgent('Lead', 'lead')->latestSession()->sole();

        $rights = $this->app->make(SessionPolicyReader::class)->policyFor($session->id)->delegationRights();

        $this->assertSame(
            [true, false, 2],
            [$rights->permits(ProfileKey::fromString('journal-researcher')), $rights->permits(ProfileKey::fromString('lead')), $rights->directLimit],
        );
    }

    public function test_a_root_resolves_to_itself_and_a_session_for_a_job_is_bound_to_it(): void
    {
        $root = $this->journal->owner()->createAgent('Main');
        $parentSession = $root->latestSession()->sole();
        $child = $this->journal->createAgent('Child');
        $assignment = SubagentAssignment::create(
            ActorReference::ofClass(Agent::class, $root->id),
            $root,
            'message-1',
            CarbonImmutable::now()->addHour(),
        );
        $job = SubagentJob::create(
            $assignment,
            $parentSession,
            $child,
            'inbox-1',
            'brief-1',
            new AdmittedSubagentPolicy('agent', 1, $parentSession->account_id, 'claude', 'haiku', 'low', new DelegationPolicy()),
            CarbonImmutable::now()->addHour(),
        );

        $session = $this->app->make(AgentSessions::class)->start(
            $child,
            $parentSession->driver_key,
            $parentSession->account_id,
            'haiku',
            'low',
            new SubagentJobBinding($job->id, $parentSession->id),
        );

        $this->assertSame([$root->id, 0], [$root->root_id, $root->depth]);
        $this->assertSame([$job->id, $parentSession->id], [$session->subagent_job_id, $session->parent_session_id]);
        $this->assertNull($parentSession->subagent_job_id);
    }

    public function test_a_retired_revision_starts_no_session(): void
    {
        $this->journal->owner()->idleAgent('Main')->openSession('Main', 'First');
        $this->journal->asOwner(new RevokeProfilesCommand([ProfileKey::fromString('agent')]));
        $this->expectException(StartRefused::class);

        $this->journal->openSession('Main', 'Second');
    }
}
