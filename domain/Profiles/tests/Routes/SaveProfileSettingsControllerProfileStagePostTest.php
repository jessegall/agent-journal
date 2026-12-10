<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'accounts.profile-stage')]
final class SaveProfileSettingsControllerProfileStagePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->payload(['version' => ['settingsVersion' => 0, 'activeRevision' => 1], 'settings' => ['label' => 'Writer', 'description' => 'Draft', 'defaults' => ['drivers' => []], 'grants' => [], 'skills' => []]])
            ->expects(SaveProfileSettingsDraftCommand::class)
            ->reply(SaveProfileSettingsDraftCommand::class, 1)
            ->hiddenFrom('Member');
    }
}
