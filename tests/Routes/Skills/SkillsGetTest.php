<?php

declare(strict_types=1);

namespace Tests\Routes\Skills;

use App\Http\Controllers\Skills\SkillsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Skills page: every skill, with none read beside the list.
 */
#[TestsRoute('GET', 'accounts.skills')]
final class SkillsGetTest extends GuardedRouteEntryTestCase
{
    public function test_every_skill_is_listed_on_and_given_to_every_profile_with_none_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.skills'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SkillsController::PAGE)
                ->where('skills.0.isOn', true)
                ->where('skills.0.profileCount', 3)
                ->missing('shown')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
