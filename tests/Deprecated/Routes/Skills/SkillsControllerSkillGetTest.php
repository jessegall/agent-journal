<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Skills;

use App\Deprecated\Http\Layouts\Skills\SkillsPageLayout;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\Enums\SkillSwitch;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner reads one skill beside the list: whether it is on, its front matter and text, and each profile's access.
 */
#[TestsRoute('GET', 'accounts.skill')]
final class SkillsControllerSkillGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_skill_named_is_read_with_each_profile_s_access(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->setProfileSkillAccess(StartProfileKey::fromString('agent'), 'journal-shell', SkillAccess::Mandatory);
        $journal->asOwner(new SwitchSkillCommand(SkillSwitch::Off, 'journal-shell'));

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
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
