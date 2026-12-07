<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Http\Layouts\Profiles\ProfilesPageLayout;
use App\Profiles\ProfileKey;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Skills\Enums\SkillAccess;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one profile.
 */
#[TestsRoute('GET', 'accounts.profile')]
final class ProfilesControllerProfileGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_profile_named_is_read_beside_the_list(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.profile', ['profile' => 'agent']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesPageLayout::COMPONENT)
                ->where('target.key', 'agent')
                ->where('layout.selectedKey', 'agent')
                ->where('layout.slotComponent.path', 'pages/profiles/partials/ProfileReader')
                ->where('target.isRetired', false)
                ->has('target.tier')
                ->has('target.rules.groups')
                ->where('skills.given.0.access', 'access')
                ->where('skills.addable', [])
                ->etc(),
        );
    }

    public function test_a_skill_taken_away_from_the_profile_is_offered_to_add_again(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->asOwner(
            new SetProfileSkillAccessCommand(ProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::None),
        );

        $this->actingAs($journal->ownerUser())->get(route('accounts.profile', ['profile' => 'agent']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesPageLayout::COMPONENT)
                ->where('skills.addable.0.key', 'journal-shell')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'agent',
            ])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
