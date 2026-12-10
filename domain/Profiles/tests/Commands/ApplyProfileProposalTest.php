<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Support\ProfileProposal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
        $proposal = $this->proposal(['can_dispatch_subagents' => true]);
        $this->journal->asOwner(new ApplyProfileProposalCommand($proposal));
        $revisions = ProfileRevision::query()->count();

        $this->journal->asOwner(new ApplyProfileProposalCommand($proposal));

        $this->assertSame($revisions, ProfileRevision::query()->count());
    }

    public function test_a_profile_set_without_subagents_dispatches_none_and_starts_no_agent(): void
    {
        $this->journal->owner()->installProfiles();

        $this->journal->asOwner(new ApplyProfileProposalCommand($this->proposal(['can_dispatch_subagents' => false])));

        $authorization = $this->sessionRightsOf(StartProfileKey::fromString('scribe'));
        $rights = [$authorization->permitsJournalDispatch(), $authorization->permitsDirectStart(), $authorization->canDispatchNativeSubagents];
        $this->assertSame([false, false, false], $rights);
    }

    public function test_native_subagents_without_journal_subagents_are_refused_and_nothing_changes(): void
    {
        $this->journal->owner()->installProfiles();
        $revisions = ProfileRevision::query()->count();
        $proposal = $this->proposal(['can_dispatch_subagents' => false, 'can_dispatch_native_subagents' => true]);

        $this->assertThrows(fn () => $this->journal->asOwner(new ApplyProfileProposalCommand($proposal)), ProfileDraftRefused::class);

        $this->assertSame($revisions, ProfileRevision::query()->count());
    }

    /**
     * One profile, scribe, with the dispatch settings given.
     *
     * @param  array<string, bool>  $dispatch
     */
    private function proposal(array $dispatch): ProfileProposal
    {
        $configuration = ['revision' => 1, 'profiles' => ['scribe' => $dispatch]];

        return ProfileProposal::fromConfiguration($configuration);
    }

    private function sessionRightsOf(StartProfileKey $key): SessionAuthorization
    {
        $profile = Profile::query()->withKey($key)->sole();

        return $profile->currentRevision->authorization;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
