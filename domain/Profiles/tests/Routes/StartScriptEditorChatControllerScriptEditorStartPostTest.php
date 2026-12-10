<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.script-editor.start')]
final class StartScriptEditorChatControllerScriptEditorStartPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::withChat();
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

    public function test_the_editor_chat_reads_each_of_its_roots_alone(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->account('Editor account')->signInAccount('Editor account');
        $journal->openScriptEditor(StartProfileKey::fromString('agent'));

        $journal->get('scripts.profile-script', ['profile' => 'agent'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('editorUnreadCount')
                ->reloadOnly('editorUnreadCount', fn (AssertableInertia $loaded) => $loaded
                    ->where('editorUnreadCount', 0)
                    ->missing('scriptEditorChat')
                    ->missing('editorConversation')
                    ->missing('editorMembers')
                    ->missing('editorRunningCommand')
                    ->missing('editorDebugLines')
                    ->etc())
                ->reloadOnly('editorMembers', fn (AssertableInertia $loaded) => $loaded
                    ->has('editorMembers.participants')
                    ->missing('editorUnreadCount')
                    ->missing('editorConversation')
                    ->etc())
                ->reloadOnly('editorConversation', fn (AssertableInertia $loaded) => $loaded
                    ->has('editorConversation.selectedInboxId')
                    ->missing('editorUnreadCount')
                    ->missing('editorMembers')
                    ->etc()));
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
