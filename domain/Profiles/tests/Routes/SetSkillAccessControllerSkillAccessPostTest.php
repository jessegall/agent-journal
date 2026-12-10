<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Enums\SkillAccess;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner sets what one profile's agents get of a skill, from the skill's page or the profile's.
 */
#[TestsRoute('POST', 'accounts.skill-access')]
final class SetSkillAccessControllerSkillAccessPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['skill' => 'journal-shell', 'profile' => 'agent'])
            ->payload(['access' => SkillAccess::Mandatory->value])
            ->expects(SetProfileSkillAccessCommand::class, [
                'profile' => StartProfileKey::fromString('agent'),
                'skill' => 'journal-shell',
                'access' => SkillAccess::Mandatory,
            ])
            ->hiddenFrom('Member');
    }
}
