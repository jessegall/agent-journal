<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use App\Profiles\ProfileKey;
use Domain\Scripts\Data\ScriptSource;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner saves the editor's script at the revision the page holds; a user the page is hidden from is refused.
 */
#[TestsRoute('POST', 'scripts.save-draft')]
final class SaveDraftPageControllerSaveDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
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
                'profile' => ProfileKey::fromString('draft-test'),
                'expectedRevision' => 0,
                'source' => new ScriptSource('start'),
            ])
            ->hiddenFrom('Member');
    }
}
