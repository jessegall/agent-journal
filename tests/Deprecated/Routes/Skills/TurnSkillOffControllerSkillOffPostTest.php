<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Skills;

use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
            ->expects(SwitchSkillCommand::class, ['skill' => 'journal-shell'])
            ->hiddenFrom('Member');
    }
}
