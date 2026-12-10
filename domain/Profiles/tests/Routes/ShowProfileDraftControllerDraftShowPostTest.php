<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ReadScriptDraft\ReadScriptDraftCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Dtos\ScriptValidation;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user reads a profile's shared script draft: nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.draft.show')]
final class ShowProfileDraftControllerDraftShowPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $validation = new ScriptValidation([], [], null, '', '');
        $draft = ProfileDraftData::fromValidation(
            StartProfileKey::fromString('draft-test'),
            0,
            ScriptSource::none(),
            $validation,
        );

        return RouteCall::as(Caller::User)
            ->payload(['profile' => 'draft-test'])
            ->reply(ReadScriptDraftCommand::class, $draft)
            ->expects(ReadScriptDraftCommand::class);
    }
}
