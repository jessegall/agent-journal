<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Support\ProfileProposal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner activates a proposal and a new profile in it becomes a profile with a revision; a proposal with one
 * refused profile changes nothing, and an agent is refused activating one.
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

    public function test_an_agent_is_refused_activating_profiles(): void
    {
        $this->journal->idleAgent('Reader')->startSession('Reader', 'Reader');
        $command = new ActivateProfilesCommand($this->proposal(['can_dispatch_subagents' => false]));

        $this->assertThrows(fn () => $this->journal->runAs('Reader', $command), CommandAdmissionRefused::class);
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

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
