<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Http\Actions\PageActionAccess;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Dialogs\ProjectDockerDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a user may not do is not offered to them, and an owner of the journal is offered all of it.
 */
#[TestSubject(PageActionAccess::class)]
final class PageActionAccessTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;

    private Project $project;

    private AgentResource $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->project = $this->readyProject();
        $this->agent = $this->agentWithProjects($this->project);
    }

    public function test_the_page_of_a_project_offers_a_second_user_only_what_everyone_may_do(): void
    {
        $this->actor();

        $this->get(route('projects.show', $this->project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.actions', [])
            ->missing('sections.docker.switch')
            ->missing('sections.removal')
            ->has('sections.backups.action')
            ->has('sections.files.action'));

        $this->actingOwner();

        $review = DialogReferenceData::to(CheckoutChangesDialog::class)->key;
        $delete = DialogReferenceData::to(DeleteProjectDialog::class)->key;

        $this->get(route('projects.show', $this->project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.actions.0.dialog.key', $review)
            ->has('sections.docker.switch')
            ->where('sections.removal.rows', fn (Collection $removals): bool => $removals
                ->contains(static fn (array $removal): bool => $removal['actions'][0]['key'] === $delete)));
    }

    public function test_an_empty_project_offers_a_second_user_no_way_to_give_it_files(): void
    {
        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));
        $address = route('projects.show', $empty->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->has('sections.ways.2'));

        $this->actor();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->where('sections.ways', []));
    }

    public function test_the_menu_of_a_project_leaves_out_what_the_viewer_may_not_do(): void
    {
        $dialogs = array_map(
            static fn (string $dialog): string => DialogReferenceData::to($dialog)->key,
            [ProjectDockerDialog::class, DeleteProjectDialog::class],
        );

        $offered = $this->menuKeysFor($this->actor());

        $this->assertSame([], array_intersect($dialogs, $offered));
        $this->assertNotSame([], preg_grep('/CreateProjectBackupCommand/', $offered));

        $this->assertSame($dialogs, array_values(array_intersect($dialogs, $this->menuKeysFor($this->actingOwner()))));
    }

    public function test_the_page_of_an_agent_offers_a_second_user_nothing_that_changes_it(): void
    {
        $this->app->make(ScratchVolumeResolver::class)->volumeOf($this->agent->actorId());

        $address = route('agents.show', $this->agent->id);
        $files = DialogReferenceData::to(AgentFilesDialog::class);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.settings', 3)
            ->where('reader.sections', self::holds(?, $files->key)));

        $this->actor();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.settings', [])
            ->where('reader.sections', fn (Collection $sections): bool => ! self::holds($sections, $files->key)));
    }

    public function test_the_projects_of_an_agent_are_not_offered_to_a_second_user_of_its_chat(): void
    {
        $second = $this->newActor();
        $chat = $this->inboxWith($this->actingOwner(), $second, $this->agent);
        $title = __('projects.agent_setting.title');

        $this->assertContains($title, $this->settingTitlesIn($chat->id));

        $this->actingAs($second);
        $this->current()->actAs($second);

        $this->assertNotContains($title, $this->settingTitlesIn($chat->id));
    }

    public function test_the_policy_of_a_dialog_or_a_command_says_who_is_offered_it(): void
    {
        $dialog = DialogReferenceData::forRecord(
            DeleteStorageDialog::class,
            $this->project->storages->firstOrFail()->id,
        );

        $delete = PageActionData::dialog('Delete', $dialog);
        $restore = PageActionData::ofCommand('Restore', RestoreProjectBackupCommand::class, $this->project->id);
        $backUp = PageActionData::ofCommand('Back up', CreateProjectBackupCommand::class, $this->project->id);
        $link = PageActionData::post('Link', route('projects.link', $this->project->id));
        $actions = [$delete, $restore, $backUp, $link];

        $this->assertSame([false, false, true, false], $this->offeredTo($this->actor(), $actions));
        $this->assertSame([true, true, true, true], $this->offeredTo($this->actingOwner(), $actions));
    }

    public function test_a_record_every_user_may_change_is_not_read_again_for_its_buttons(): void
    {
        $viewer = $this->actor();
        $data = CreateDocumentData::new(title: 'Plan', body: 'What we do next.');
        $document = $this->dispatch(new CreateDocumentCommand($data));
        $delete = PageActionData::ofCommand('Delete', DeleteDocumentCommand::class, $document->id);

        $this->app->make(Request::class)->setUserResolver(static fn (): Actor => $viewer);

        DB::enableQueryLog();

        $this->assertSame([true], $this->offeredTo($viewer, [$delete]));
        $this->assertSame([], DB::getQueryLog());
    }

    /**
     * Whether each action is offered to the viewer.
     *
     * @param  Actor  $viewer
     * @param  list<PageActionData>  $actions
     * @return list<bool>
     */
    private function offeredTo(Actor $viewer, array $actions): array
    {
        $access = $this->app->make(PageActionAccess::class);

        return array_map($access->allows(?, $viewer), $actions);
    }

    /**
     * Whether a line of the sections opens the dialog with the key.
     *
     * @param  Collection<int, array<string, mixed>>  $sections
     * @param  string  $dialogKey
     * @return bool
     */
    private static function holds(Collection $sections, string $dialogKey): bool
    {
        return $sections->pluck('lines.*.action.dialog.key')->flatten()->contains($dialogKey);
    }

    /**
     * The keys of the items in the menu of the project, as the viewer opens it.
     *
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function menuKeysFor(Actor $viewer): array
    {
        $request = MenuRequest::of(RecordMenu::KEY, "project:{$this->project->id}", $viewer);
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        return array_map(
            static fn (MenuItemData $item): string => $item->key,
            array_merge(...array_column($menu->groups, 'items')),
        );
    }

    /**
     * The titles of the settings in the menu of the agent of the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function settingTitlesIn(string $chatId): array
    {
        $titles = [];

        $this->get(route('chats.show', $chatId))->assertInertia(function (AssertableInertia $page) use (&$titles): void {
            $titles = array_column($page->toArray()['props']['agentMenu']['agent']['settings'], 'title');
        });

        return $titles;
    }
}
