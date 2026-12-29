<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Options\Some;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Http\Actions\PageActionAccess;
use App\Http\Actions\PageCommandAccess;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Exceptions\ActionRefused;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Commands\UndockChatItems\UndockChatItemsCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Enums\InboxAccess;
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
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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

    private Actor $maker;

    private Project $project;

    private AgentResource $agent;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->maker = $this->actor();

        $this->project = $this->readyProject();
        $this->agent = $this->agentWithProjects($this->project);
    }

    public function test_the_page_of_a_project_offers_a_second_user_what_it_offers_its_maker(): void
    {
        $this->actor();

        $review = DialogReferenceData::to(CheckoutChangesDialog::class)->key;
        $delete = DialogReferenceData::to(DeleteProjectDialog::class)->key;

        $this->get(route('projects.show', $this->project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.agents.rows.0.actions.0.dialog.key', $review)
            ->has('sections.docker.switch')
            ->has('sections.backups.action')
            ->has('sections.files.action')
            ->where('sections.removal.rows', fn (Collection $removals): bool => $removals
                ->contains(static fn (array $removal): bool => $removal['actions'][0]['key'] === $delete)));
    }

    public function test_an_empty_project_offers_a_second_user_the_ways_to_give_it_files(): void
    {
        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Empty')));

        $this->actor();

        $this->get(route('projects.show', $empty->id))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('sections.ways.2'));
    }

    public function test_the_menu_of_a_project_offers_a_second_user_what_it_offers_its_maker(): void
    {
        $dialogs = array_map(
            static fn (string $dialog): string => DialogReferenceData::to($dialog)->key,
            [ProjectDockerDialog::class, DeleteProjectDialog::class],
        );

        $offered = $this->menuKeysFor($this->actor());

        $this->assertSame($dialogs, array_values(array_intersect($dialogs, $offered)));
        $this->assertNotSame([], preg_grep('/CreateProjectBackupCommand/', $offered));
    }

    public function test_the_page_of_an_agent_offers_a_second_user_what_changes_it(): void
    {
        $this->app->make(ScratchVolumeResolver::class)->volumeOf($this->agent->actorId());

        $files = DialogReferenceData::to(AgentFilesDialog::class);

        $this->actor();

        $this->get(route('agents.show', $this->agent->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.settings', 3)
            ->where('reader.sections', self::holds(?, $files->key)));
    }

    public function test_the_projects_of_an_agent_are_offered_to_a_second_user_of_its_chat(): void
    {
        $second = $this->newActor();
        $chat = $this->inboxWith($this->actingOwner(), $second, $this->agent);
        $title = __('projects.agent_setting.title');

        $this->assertContains($title, $this->settingTitlesIn($chat->id));

        $this->actingAs($second);
        $this->current()->actAs($second);

        $this->assertContains($title, $this->settingTitlesIn($chat->id));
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

        $this->assertSame([true, true, true, true], $this->offeredTo($this->actor(), $actions));
    }

    public function test_every_user_is_offered_the_actions_of_a_chat_and_may_submit_them(): void
    {
        $owner = $this->actor();
        $member = $this->newActor();
        $reader = $this->newActor();
        $stranger = $this->newActor();
        $other = $this->newActor();
        $memberIds = [$owner->actorId(), $member->actorId(), $reader->actorId(), $other->actorId()];
        $data = CreateInboxData::new('Team');
        $chat = $this->dispatch(new CreateInboxCommand($data, $memberIds, new Some($owner->actorId())));

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $plan = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Plan', body: 'Next.')));

        $siteData = CreateChatPinData::new('Site', 'https://example.com');
        $pin = $this->dispatch(new CreateChatPinCommand($chat->id, $siteData));
        $card = $this->dispatch(new CreateDockItemCommand($chat->id, CreateDockItemData::new("document:{$plan->id}")));
        $pinnedData = UpdateDockItemData::new($card->version, new DockItemPinData(isPinned: true));

        $commands = [
            new RenameInboxCommand($chat->id, RenameInboxData::new('Renamed')),
            new DeleteInboxCommand($chat->id),
            new AddInboxMemberCommand($chat->id, $stranger->actorId()),
            new ChangeInboxAccessCommand($chat->id, $other->actorId(), InboxAccess::Read),
            new RemoveInboxMemberCommand($chat->id, $other->actorId()),
            new CreateChatPinCommand($chat->id, CreateChatPinData::new('Site', 'https://example.com')),
            new CreateDockItemCommand($chat->id, CreateDockItemData::new("document:{$plan->id}")),
            new UndockChatItemsCommand($chat->id, UndockItemsData::new([])),
            new LeaveInboxCommand($chat->id),
            new DeleteChatPinCommand($chat->id, $pin->id),
            new UpdateDockItemCommand($chat->id, $card->id, $pinnedData),
            new UndockItemCommand($chat->id, $card->id, UndockItemData::new()),
        ];

        $all = array_fill(0, 12, true);

        foreach ([$owner, $member, $reader, $stranger] as $viewer) {
            $this->assertOfferedAsSubmitted($all, $viewer, $commands, $chat->id);
        }
    }

    public function test_a_user_adds_the_agent_of_another_to_a_chat(): void
    {
        $owner = $this->actor();
        $data = CreateInboxData::new('Team');
        $chat = $this->dispatch(new CreateInboxCommand($data, [$owner->actorId()], new Some($owner->actorId())));
        $mine = new AddInboxMemberCommand($chat->id, $owner->actorId());
        $theirs = new AddInboxMemberCommand($chat->id, $this->agent->actorId());

        $this->assertSame([true, true], [$this->isSubmitted($owner, $mine), $this->isSubmitted($owner, $theirs)]);
    }

    public function test_every_user_is_offered_to_dismiss_an_agent(): void
    {
        $member = $this->newActor();
        $reader = $this->newActor();
        $chat = $this->inboxWith($this->maker, $member, $reader, $this->agent);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $dismiss = [new DismissAgentCommand($this->agent->id)];

        $this->assertOfferedAsSubmitted([true], $this->maker, $dismiss, $this->agent->id);
        $this->assertOfferedAsSubmitted([true], $member, $dismiss, $this->agent->id);
        $this->assertOfferedAsSubmitted([true], $reader, $dismiss, $this->agent->id);
        $this->assertOfferedAsSubmitted([true], $this->newActor(), $dismiss, $this->agent->id);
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
     * Asserts what of the commands the viewer is offered, and that it may submit exactly those.
     *
     * @param  list<bool>  $expected
     * @param  Actor  $viewer
     * @param  list<Command>  $commands
     * @param  string  $recordId  the record the buttons of the commands are on
     * @return void
     */
    private function assertOfferedAsSubmitted(array $expected, Actor $viewer, array $commands, string $recordId): void
    {
        $this->actingAs($viewer);

        $this->current()->actAs($viewer);

        $offers = array_map(
            static fn (Command $command): PageActionData => PageActionData::ofCommand(
                class_basename($command),
                $command::class,
                $recordId,
            ),
            $commands,
        );

        $this->assertSame($expected, $this->offeredTo($viewer, $offers), 'offered');
        $this->assertSame($expected, array_map($this->isSubmitted($viewer, ?), $commands), 'submitted');
    }

    /**
     * Whether a page may submit the command for the viewer.
     */
    private function isSubmitted(Actor $viewer, Command $command): bool
    {
        $this->actingAs($viewer);

        $this->current()->actAs($viewer);

        try {
            $this->app->make(PageCommandAccess::class)->assertAllowed($command);
        } catch (ActionRefused|NotFoundHttpException) {
            return false;
        }

        return true;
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
