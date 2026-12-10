<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.edit-draft')]
final class EditDraftPageControllerEditDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        $validation = new ScriptValidation([], [], null, '', '');
        $draft = ProfileDraftData::fromValidation(StartProfileKey::fromString('agent'), 0, ScriptSource::none(), $validation, 1);

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->payload(['working_version' => 0, 'start' => 0, 'before' => '', 'after' => 'example'])
            ->expects(EditScriptDraftCommand::class)
            ->reply(EditScriptDraftCommand::class, $draft)
            ->hiddenFrom('Member');
    }
}
