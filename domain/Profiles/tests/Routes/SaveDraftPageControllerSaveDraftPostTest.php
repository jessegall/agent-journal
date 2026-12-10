<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Scripts\Data\ScriptSource;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner saves the editor's script at the revision the page holds; a user the page is hidden from is refused.
 */
#[TestsRoute('POST', 'scripts.save-draft')]
final class SaveDraftPageControllerSaveDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'draft-test',
            ])
            ->payload([
                'request_key' => 'save-draft-1',
                'profile' => 'draft-test',
                'expectedRevision' => 0,
                'source' => 'start',
            ])
            ->reply(SaveProfileDraftCommand::class, 1)
            ->expects(SaveProfileDraftCommand::class, [
                'profile' => StartProfileKey::fromString('draft-test'),
                'expectedRevision' => 0,
                'source' => new ScriptSource('start'),
            ])
            ->hiddenFrom('Member');
    }
}
