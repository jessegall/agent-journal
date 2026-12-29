<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;
use Domain\TestExtension\Data\StartNotesChatData;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension starts a chat with a new agent in a project, from the menu of that project.
 */
#[TestSubject(StartNotesChatCommand::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class StartNotesChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsStorage;

    public function test_the_step_in_the_menu_of_a_project_opens_a_chat_with_an_agent_that_works_there(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $project = $this->readyProject();

        $response = $this->post($this->addressInMenuOf($project->id));

        $response->assertRedirect(route('chats.show', Inbox::query()->sole()->id));

        $this->assertSame(Agent::query()->sole()->actor_id, $project->allCheckouts()->sole()->actor_id);
    }

    public function test_a_user_without_an_account_is_told_so(): void
    {
        $this->actor();

        $command = new StartNotesChatCommand(StartNotesChatData::new($this->readyProject()->id));

        $this->assertThrows(fn (): mixed => $this->dispatch($command), NotesRefused::class);
        $this->assertDatabaseCount('agents', 0);
    }

    /**
     * Where the step of the extension in the menu of the project posts to.
     */
    private function addressInMenuOf(string $projectId): string
    {
        $request = new MenuRequest(RecordMenu::KEY, "project:{$projectId}", $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray();

        return collect($menu['groups'])->firstWhere('key', 'test-notes')['items'][0]['action']['page']['href'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
