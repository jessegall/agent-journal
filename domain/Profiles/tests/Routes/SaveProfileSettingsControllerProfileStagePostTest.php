<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'accounts.profile-stage')]
final class SaveProfileSettingsControllerProfileStagePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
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
