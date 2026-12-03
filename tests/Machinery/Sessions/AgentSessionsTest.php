<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ProfileRevision;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\SessionPolicyReader;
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

    public function test_a_retired_revision_starts_no_session(): void
    {
        $this->journal->owner()->idleAgent('Main')->openSession('Main', 'First');
        $this->journal->asOwner(new RevokeProfilesCommand([ProfileKey::fromString('agent')]));
        $this->expectException(StartRefused::class);

        $this->journal->openSession('Main', 'Second');
    }
}
