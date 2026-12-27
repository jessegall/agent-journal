<?php

declare(strict_types=1);

namespace Tests\Http\Dialogs;

use App\Authorization\Policy;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\DialogObject;
use App\Http\Dialogs\DialogRegistry;
use App\Http\Dialogs\HandOverRecordDialog;
use App\Http\Dialogs\HandOverRecordsOfDialog;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Http\Dialogs\AccountTokenDialog;
use Domain\Integrations\Http\Dialogs\ChangeReviewDialog;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\SentryAddressDialog;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Http\Dialogs\ServiceTokenDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Projects\Http\Dialogs\AgentProjectsDialog;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Tags\Http\Dialogs\JoinTagDialog;
use Domain\Tags\Http\Dialogs\RenameTagDialog;
use Domain\Tasks\Http\Dialogs\GiveTaskDialog;
use Domain\Tasks\Http\Dialogs\MoveTaskDialog;
use Domain\Toolkits\Http\Dialogs\CopyToolkitDialog;
use Domain\Toolkits\Http\Dialogs\CreateToolkitDialog;
use Domain\Toolkits\Http\Dialogs\EditToolkitDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * Every dialog that opens a record names who may open it, with the policy of that record. The few that ask nothing stand
 * here with the reason.
 */
#[EngineTest(OpenDialogReader::class)]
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
            CopyToolkitDialog::class,
            EditToolkitDialog::class,
            ServiceTokenDialog::class,
            CreateToolkitDialog::class,
            ProfileReviewDialog::class,
            ProfilePreviewDialog::class,
        ],
        'It decides for itself, as its record is no root record or need not be there.' => [
            MarkDialog::class,
            JoinTagDialog::class,
            ChatUsersDialog::class,
            RenameTagDialog::class,
            AddAccountDialog::class,
            ServiceSourceDialog::class,
            SentryAddressDialog::class,
            ShareRecordDialog::class,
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

    public function test_every_open_dialog_still_takes_a_record_without_a_policy(): void
    {
        $this->assertSame([], array_values(array_diff(self::openDialogs(), $this->unguardedDialogs())));
    }

    public function test_the_dialogs_of_an_agent_and_its_work_are_not_found_for_a_second_user(): void
    {
        $this->fakeSecrets();
        $this->fakeLinear();

        $this->actor();

        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($agent->actorId));
        $account = new CreateIntegrationAccountCommand(CreateIntegrationAccountData::new(provider: 'linear'));
        $accountId = $this->asActor($agent->actorId, fn (): string => $this->dispatch($account)->id);

        $this->assertNotFoundForSecondUser([
            DialogReferenceData::forRecord(AgentFilesDialog::class, $scratch->id),
            DialogReferenceData::forRecord(AccountTokenDialog::class, $accountId),
            DialogReferenceData::forRecord(AgentProjectsDialog::class, $agent->id),
            DialogReferenceData::forRecord(DeleteProjectDialog::class, $project->id),
            DialogReferenceData::forRecord(CheckoutChangesDialog::class, $this->checkoutsOf($agent)[0]->id),
        ]);
    }

    public function test_the_dialogs_of_a_service_and_of_the_files_of_a_project_are_not_found_for_a_second_user(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $storages = $this->readyProject()->storages;

        $this->assertNotFoundForSecondUser([
            DialogReferenceData::forRecord(ServiceSourceDialog::class, $account->id),
            DialogReferenceData::forRecord(DeleteStorageDialog::class, $storages->firstOrFail()->id),
        ]);
    }

    /**
     * Asserts that a second user finds none of the dialogs.
     *
     * @param  list<DialogReferenceData>  $dialogs
     */
    private function assertNotFoundForSecondUser(array $dialogs): void
    {
        $this->actor();

        foreach ($dialogs as $dialog) {
            $this->assertDialogNotFound(route('projects.index'), $dialog);
        }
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
            static fn (string $dialog): bool => self::takesRecord($dialog)
                && ! Reflector::of($dialog)->hasAttribute(Policy::class),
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
