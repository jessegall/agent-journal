<?php

declare(strict_types=1);

namespace Tests\Routes\Skills;

use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner turns a skill off for the whole journal from its page.
 */
#[TestsRoute('POST', 'accounts.skill-off')]
final class TurnSkillOffControllerSkillOffPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['skill' => 'journal-shell'])
            ->expects(DisableSkillCommand::class, ['skill' => 'journal-shell'])
            ->hiddenFrom('Member');
    }
}
