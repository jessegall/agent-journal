<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxListing;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;
use Domain\TestExtension\Data\StartNotesChatData;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension starts a chat with a new agent in a project, from the menu of that project.
 */
#[TestSubject(StartNotesChatCommand::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class StartNotesChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProfiles;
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

    public function test_a_chat_started_on_a_profile_has_an_agent_that_works_by_it(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $profile = $this->profile(['driver' => 'codex', 'model' => new CodexAccountProvider()->models()->everyday()->key()]);
        $data = StartNotesChatData::new($this->readyProject()->id, $profile->id);

        $chat = $this->dispatch(new StartNotesChatCommand($data));

        $this->assertSame($profile->id, Profile::query()->forAgent($chat->agentActorId)->sole()->id);
    }

    public function test_a_chat_started_unlisted_stands_in_no_list(): void
    {
        $viewer = $this->actor();

        $this->codexAccount('Work');

        $data = StartNotesChatData::new($this->readyProject()->id, listing: InboxListing::Unlisted);

        $chat = $this->dispatch(new StartNotesChatCommand($data));
        $filters = InboxFilters::chatsVisibleTo($viewer)->only($chat->inbox->id);

        $this->assertFalse($this->domain(InboxesApi::class)->findFirst($filters)->isDefined());
    }

    public function test_a_profile_there_is_not_is_refused_and_no_chat_is_left(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $data = StartNotesChatData::new($this->readyProject()->id, strtolower((string) Str::ulid()));
        $command = new StartNotesChatCommand($data);

        $this->assertThrows(fn (): mixed => $this->dispatch($command), ModelNotFoundException::class);
        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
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
