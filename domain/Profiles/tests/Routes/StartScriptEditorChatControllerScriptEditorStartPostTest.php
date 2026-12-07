<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.script-editor.start')]
final class StartScriptEditorChatControllerScriptEditorStartPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    public function test_the_script_editor_offers_the_installed_panel(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $journal->get('scripts.profile-script', ['profile' => 'agent'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('editorPanels', 1)
                ->reloadOnly('scriptEditorChat', fn (AssertableInertia $loaded) => $loaded
                    ->has('scriptEditorChat.startAddress')));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->expects(StartScriptEditorChatCommand::class)
            ->hiddenFrom('Member');
    }
}
