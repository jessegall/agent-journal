<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Access\Data\SessionAuthorization;
use App\Access\Exceptions\ProfilePolicyRefused;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Support\ProfileProposal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A checked proposal becomes the next revision of each profile in it, authored by the actor of the action.
 */
#[TestsCommand(ApplyProfileProposalCommand::class)]
final class ApplyProfileProposalTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_profile_its_proposal_leaves_unchanged_keeps_its_current_revision(): void
    {
        $this->journal->owner()->installProfiles();
        $proposal = ProfileProposal::fromConfiguration(config('journal.profiles'))->withBuiltIns();
        $revisions = ProfileRevision::query()->count();

        $this->journal->asOwner(new ApplyProfileProposalCommand($proposal));

        $this->assertSame($revisions, ProfileRevision::query()->count());
    }

    public function test_a_profile_set_without_subagents_dispatches_none_and_starts_no_agent(): void
    {
        $this->journal->owner()->installProfiles();

        $this->journal->asOwner(new ApplyProfileProposalCommand($this->proposal(['can_dispatch_subagents' => false])));

        $authorization = $this->authorizationOf(StartProfileKey::fromString('scribe'));
        $rights = [$authorization->permitsJournalDispatch(), $authorization->permitsDirectStart(), $authorization->canDispatchNativeSubagents];
        $this->assertSame([false, false, false], $rights);
    }

    public function test_native_subagents_without_journal_subagents_are_refused_and_nothing_changes(): void
    {
        $this->journal->owner()->installProfiles();
        $revisions = ProfileRevision::query()->count();
        $proposal = $this->proposal(['can_dispatch_subagents' => false, 'can_dispatch_native_subagents' => true]);

        $this->assertThrows(fn () => $this->journal->asOwner(new ApplyProfileProposalCommand($proposal)), ProfilePolicyRefused::class);

        $this->assertSame($revisions, ProfileRevision::query()->count());
    }

    public function test_a_revision_made_before_the_settings_keeps_its_grants_right_and_gains_no_native_one(): void
    {
        $this->journal->owner()->installProfiles();

        $authorization = $this->authorizationOf(ProfileBase::agent()->key);

        $this->assertNull($authorization->canDispatchSubagents);
        $this->assertTrue($authorization->permitsJournalDispatch());
        $this->assertFalse($authorization->canDispatchNativeSubagents);
    }

    /**
     * The built-in profiles and one more, scribe, on the main agent's base with the dispatch settings given.
     *
     * @param  array<string, bool>  $dispatch
     */
    private function proposal(array $dispatch): ProfileProposal
    {
        $configuration = ['revision' => 1, 'profiles' => ['scribe' => ['base' => 'agent', ...$dispatch]]];

        return ProfileProposal::fromConfiguration($configuration)->withBuiltIns();
    }

    private function authorizationOf(StartProfileKey $key): SessionAuthorization
    {
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        return $profile->currentRevision->authorization;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
