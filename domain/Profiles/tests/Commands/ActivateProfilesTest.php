<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Support\ProfileProposal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner activates a proposal and a new profile in it becomes a profile with a revision; a proposal with one
 * refused profile changes nothing.
 */
#[TestsCommand(ActivateProfilesCommand::class)]
final class ActivateProfilesTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles();
    }

    public function test_a_new_profile_in_the_proposal_gets_its_first_revision(): void
    {
        $proposal = $this->proposal(['can_dispatch_subagents' => false]);
        $activation = $this->journal->asOwner(new ActivateProfilesCommand($proposal))->get();

        $scribe = KeyedProfileResolver::withKey(StartProfileKey::fromString('scribe'))->resolve();
        $this->assertNotSame('', $activation->configurationDigest);
        $this->assertSame(1, $scribe->currentRevision->revision);
    }

    public function test_a_proposal_with_a_refused_profile_changes_nothing(): void
    {
        $revisions = ProfileRevision::query()->count();
        $refused = $this->proposal(['can_dispatch_subagents' => false, 'can_dispatch_native_subagents' => true]);

        $this->assertThrows(fn () => $this->journal->asOwner(new ActivateProfilesCommand($refused)), ProfileDraftRefused::class);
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

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
