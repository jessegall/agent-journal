<?php

declare(strict_types=1);

namespace Tests\Http\Dialogs;

use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\DialogObject;
use App\Http\Dialogs\DialogRegistry;
use App\Http\Dialogs\HandOverRecordDialog;
use App\Http\Dialogs\HandOverRecordsOfDialog;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Middleware\OwnerGuard;
use App\Http\Publishing\PublicationReviewDialog;
use App\Http\Requests\DialogRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Chat\Http\Dialogs\DockInChatDialog;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\SentryAddressDialog;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\Plans\Http\Dialogs\AddPhaseTaskDialog;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Projects\Http\Dialogs\AgentProjectsDialog;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Tags\Http\Dialogs\JoinTagDialog;
use Domain\Tags\Http\Dialogs\RenameTagDialog;
use Domain\Tasks\Http\Dialogs\BlockTaskDialog;
use Domain\Tasks\Http\Dialogs\GiveTaskDialog;
use Domain\Tasks\Http\Dialogs\MoveTaskDialog;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Http\Dialogs\NewTaskForHolderDialog;
use Domain\Tasks\Http\Dialogs\NewTaskOfProjectDialog;
use Domain\Toolkits\Http\Dialogs\CopyToolkitDialog;
use Domain\Toolkits\Http\Dialogs\CreateToolkitDialog;
use Domain\Toolkits\Http\Dialogs\EditToolkitDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Every dialog that opens a record names who may open it, with the policy of that record. The few that ask nothing stand
 * here with the reason.
 */
#[TestSubject(OpenDialogReader::class)]
final class OpenDialogReaderTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsIntegrations;
    use SeedsServices;

    /**
     * The dialogs that take a record and name no policy, by the reason why.
     */
    private const array OPEN = [
        'It works on what every user of the journal shares, such as tasks, profiles and toolkits.' => [
            GiveTaskDialog::class,
            MoveTaskDialog::class,
            BlockTaskDialog::class,
            NewTaskDialog::class,
            NewTaskForHolderDialog::class,
            NewTaskOfProjectDialog::class,
            CopyToolkitDialog::class,
            EditToolkitDialog::class,
            CreateToolkitDialog::class,
            ProfileReviewDialog::class,
            ProfilePreviewDialog::class,
        ],
        'It decides for itself, as its record is no root record or need not be there.' => [
            MarkDialog::class,
            JoinTagDialog::class,
            ChatUsersDialog::class,
            DockInChatDialog::class,
            RenameTagDialog::class,
            AddAccountDialog::class,
            ServiceSourceDialog::class,
            SentryAddressDialog::class,
            ShareRecordDialog::class,
            AddPhaseTaskDialog::class,
            HandOverRecordDialog::class,
            InviteJournalDialog::class,
            HandOverRecordsOfDialog::class,
        ],
        'It goes on with a draft that is kept for one viewer in one browser.' => [
            ChangeReviewDialog::class,
            ServiceReviewDialog::class,
            ServiceSignInDialog::class,
            ProposalReviewDialog::class,
            ProposalReadingDialog::class,
        ],
    ];

    public function test_a_page_without_an_open_dialog_sends_none(): void
    {
        $this->actor();

        $this->get(route('projects.index'))->assertInertia(fn (AssertableInertia $page) => $page->missing('dialog'));
    }

    public function test_a_dialog_opens_over_any_page_and_nothing_of_that_page_is_read(): void
    {
        $this->actor();

        $dialog = DialogReferenceData::to(FolderProjectDialog::class);

        $this->assertDialog(route('tasks.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.openedAs.key', $dialog->key)
            ->has('dialog.layout')
            ->missing('dialog.folderListing')
            ->missing('frame'));
    }

    public function test_a_dialog_nothing_names_is_not_found(): void
    {
        $this->actor();

        $this->assertDialogNotFound(route('projects.index'), DialogReferenceData::to(DialogObject::class));
    }

    public function test_every_dialog_that_takes_a_record_names_who_may_open_it(): void
    {
        $this->assertSame(
            [],
            array_values(array_diff($this->unguardedDialogs(), self::openDialogs())),
            'Name who may with #[Policy], or put the dialog under its reason in OPEN.',
        );
    }

    public function test_every_dialog_has_a_component_that_draws_it(): void
    {
        $dialogs = $this->app->make(DialogRegistry::class)->all();

        $this->assertContains(PublicationReviewDialog::class, $dialogs);
        $this->assertSame([], array_values(array_filter($dialogs, self::isWithoutScreen(...))));
    }

    public function test_every_open_dialog_still_takes_a_record_without_a_policy(): void
    {
        $this->assertSame([], array_values(array_diff(self::openDialogs(), $this->unguardedDialogs())));
    }

    public function test_every_dialog_of_a_page_for_owners_alone_names_who_may_open_it(): void
    {
        $dialogs = $this->dialogsForOwners();

        $this->assertContains(AddUserDialog::class, $dialogs);
        $this->assertSame([], array_values(array_filter($dialogs, self::isUnguarded(...))));
    }

    public function test_the_dialogs_of_an_agent_and_its_work_open_for_a_second_user(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($agent->actorId));

        $this->assertOpenForSecondUser([
            DialogReferenceData::forRecord(AgentFilesDialog::class, $scratch->id),
            DialogReferenceData::forRecord(AgentProjectsDialog::class, $agent->id),
            DialogReferenceData::forRecord(DeleteProjectDialog::class, $project->id),
            DialogReferenceData::forRecord(CheckoutChangesDialog::class, $this->checkoutsOf($agent)[0]->id),
        ]);
    }

    public function test_the_dialog_of_a_service_opens_for_a_second_user(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        $this->assertOpenForSecondUser([
            DialogReferenceData::forRecord(ServiceSourceDialog::class, $account->id),
        ]);
    }

    /**
     * Asserts that a second user opens each of the dialogs.
     *
     * @param  list<DialogReferenceData>  $dialogs
     */
    private function assertOpenForSecondUser(array $dialogs): void
    {
        $this->actor();

        foreach ($dialogs as $dialog) {
            $this->assertDialog(route('projects.index'), $dialog, static fn (AssertableInertia $page) => $page
                ->has('dialog'));
        }
    }

    /**
     * The dialogs a page names that only an owner may see: they open over any other page too.
     *
     * @return list<class-string<PageDialog>>
     */
    private function dialogsForOwners(): array
    {
        $pages = array_filter($this->app->make(Journal::class)->pages()->names(), self::isForOwners(...));
        $named = array_map(static fn (string $page): array => Reflector::of($page)->inheritedAttributes(Dialog::class), $pages);

        return array_merge(...array_column(array_merge(...array_values($named)), 'dialogs'));
    }

    /**
     * Whether the address of the page is kept for owners.
     *
     * @param  class-string  $page
     * @return bool
     */
    private static function isForOwners(string $page): bool
    {
        return Reflector::of($page)
            ->findAttribute(Route::class)
            ->filter(static fn (Route $route): bool => in_array(OwnerGuard::class, $route->middleware, true))
            ->isDefined();
    }

    /**
     * Whether the dialog names no policy.
     *
     * @param  class-string<PageDialog>  $dialog
     * @return bool
     */
    private static function isUnguarded(string $dialog): bool
    {
        return ! Reflector::of($dialog)->hasAttribute(Policy::class);
    }

    /**
     * Whether no file draws the dialog, so nothing would open.
     *
     * @param  class-string<PageDialog>  $dialog
     * @return bool
     */
    private static function isWithoutScreen(string $dialog): bool
    {
        return DialogReferenceData::to($dialog)
            ->component
            ->filter(self::isDrawn(...))
            ->isEmpty();
    }

    /**
     * Whether the file of the component exists.
     */
    private static function isDrawn(PageComponentData $component): bool
    {
        $folder = $component->owner
            ->map(self::folderOf(...))
            ->getOrElse(base_path());

        return is_file("{$folder}/resources/js/{$component->path}.vue");
    }

    /**
     * The folder of the domain with the name.
     */
    private static function folderOf(string $domain): string
    {
        $isCore = is_dir(base_path("domain/Core/{$domain}"));

        return $isCore ? base_path("domain/Core/{$domain}") : base_path("domain/{$domain}");
    }

    /**
     * Every dialog in OPEN.
     *
     * @return list<class-string<PageDialog>>
     */
    private static function openDialogs(): array
    {
        return array_merge(...array_values(self::OPEN));
    }

    /**
     * The dialogs that take a record and name no policy.
     *
     * @return list<class-string<PageDialog>>
     */
    private function unguardedDialogs(): array
    {
        return array_values(array_filter(
            $this->app->make(DialogRegistry::class)->all(),
            static fn (string $dialog): bool => self::takesRecord($dialog) && self::isUnguarded($dialog),
        ));
    }

    /**
     * Whether the dialog, or what reads one of its values, takes the request that names the record.
     *
     * @param  class-string  $dialog
     * @return bool
     */
    private static function takesRecord(string $dialog): bool
    {
        $classes = [$dialog];

        foreach (Reflector::of($dialog)->properties() as $property) {
            foreach ($property->findAttribute(DataResolver::class) as $value) {
                $classes[] = $value->resolver;
            }
        }

        return array_any($classes, self::takesRequest(...));
    }

    /**
     * Whether the class takes the request of a dialog, in its constructor or in a property.
     *
     * @param  class-string  $class
     * @return bool
     */
    private static function takesRequest(string $class): bool
    {
        $reflector = Reflector::of($class);

        foreach ($reflector->constructor() as $constructor) {
            foreach ($constructor->parameters() as $parameter) {
                if ($parameter->typeAssignableTo(DialogRequest::class)->isDefined()) {
                    return true;
                }
            }
        }

        return array_any(
            $reflector->properties(),
            static fn (ReflectedProperty $value): bool => $value->namedType()
                ->select(DialogRequest::class)
                ->isDefined(),
        );
    }
}
