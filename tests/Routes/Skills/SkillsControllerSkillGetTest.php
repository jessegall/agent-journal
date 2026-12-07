<?php

declare(strict_types=1);

namespace Tests\Routes\Skills;

use App\Http\Layouts\Skills\SkillsPageLayout;
use App\Profiles\ProfileKey;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Skills\Enums\SkillAccess;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner reads one skill beside the list: whether it is on, its front matter and text, and each profile's access.
 */
#[TestsRoute('GET', 'accounts.skill')]
final class SkillsControllerSkillGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_skill_named_is_read_with_each_profile_s_access(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->asOwner(
            new SetProfileSkillAccessCommand(ProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::Mandatory),
        );
        $journal->asOwner(new DisableSkillCommand('journal-shell'));

        $this->actingAs($journal->ownerUser())->get(
            route('accounts.skill', ['skill' => 'journal-shell']),
        )->assertInertia(
            fn (AssertableInertia $page) => $page->component(SkillsPageLayout::COMPONENT)
                ->where('target.skill.key', 'journal-shell')
                ->where('target.skill.isOn', false)
                ->where('target.frontMatter', fn (string $lines) => str_starts_with($lines, 'name: journal-shell'))
                ->where('target.profiles.0.profileKey', 'agent')
                ->where('target.profiles.0.access', SkillAccess::Mandatory->value)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->parameters(['skill' => 'journal-shell'])->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
