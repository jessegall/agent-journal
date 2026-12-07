<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.script-editor.replace')]
final class ReplaceScriptEditorChatControllerScriptEditorReplacePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent', 'placement' => (string) Str::ulid()])
            ->expects(ReplaceScriptEditorChatCommand::class)
            ->hiddenFrom('Member');
    }
}
