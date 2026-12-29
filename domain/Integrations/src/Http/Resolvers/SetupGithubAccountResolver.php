<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Data\StepLineData;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Enums\StepStatus;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\ImportStatusReader;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The GitHub account and the import the setup is connecting, read from the session.
 */
#[Scoped]
final readonly class SetupGithubAccountResolver
{
    public function __construct(
        private Request $request,
        private CurrentActor $current,
        private ImportStatusReader $statuses,
    ) {}

    /**
     * The setup's account; not found before the setup made one.
     */
    public function account(): IntegrationAccount
    {
        $accountId = $this->kept()->accountId;

        return IntegrationAccount::query()->findOrFail($accountId);
    }

    /**
     * The connected account the next steps read with: the one chosen, or the one the viewer connected last when none was;
     * not found without one.
     */
    public function connectedAccount(): IntegrationAccount
    {
        return once(fn (): IntegrationAccount => $this->chosenAccount()->getOrCall($this->newestAccount(...)));
    }

    /**
     * The account an earlier step chose, while it is connected.
     *
     * @return Option<IntegrationAccount>
     */
    private function chosenAccount(): Option
    {
        return SetupGithubData::fromSession($this->request->session())->flatMap(
            fn (SetupGithubData $kept): Option => $this->connectedAccounts()->whereKey($kept->accountId)->option(),
        );
    }

    /**
     * The account the viewer connected last.
     */
    private function newestAccount(): IntegrationAccount
    {
        return $this->connectedAccounts()->newestNumberFirst()->firstOrFail();
    }

    /**
     * The connected GitHub accounts of the viewer.
     *
     * @return ModelQuery<IntegrationAccount>
     */
    private function connectedAccounts(): ModelQuery
    {
        return IntegrationAccount::query()->connectedToGithub($this->current->actor());
    }

    /**
     * The import of the repository the setup chose; not found before one was chosen.
     */
    public function import(): RepositoryImport
    {
        $importId = $this->kept()->importId->getOrThrow(new NotFoundHttpException());

        return $this->account()->getImport($importId);
    }

    /**
     * Whether the command ran and connected the setup's account.
     */
    public function isConnected(): bool
    {
        return $this->account()->login->isDefined();
    }

    /**
     * The broadcasts after which the setup's account may be connected.
     *
     * @return list<string>
     */
    public function connectionEvents(): array
    {
        $account = RecordReference::to(IntegrationAccount::class, $this->kept()->accountId);

        return DataResolver::broadcastNamesAt([IntegrationAccountEvent::class], [$account]);
    }

    /**
     * How far the import of the chosen repository came, in the word of the setup's page.
     */
    public function importStatus(): string
    {
        $import = $this->import();

        if (! $import->check_status->is(ImportCheck::Passed)) {
            if ($import->check_status->is(ImportCheck::Checking)) {
                return 'checking';
            }

            return 'failed';
        }

        return match ($this->statusOf($import)) {
            ImportStatus::Preparing, ImportStatus::Filling => 'cloning',
            ImportStatus::Filled => 'cloned',
            ImportStatus::Failed => 'failed',
        };
    }

    /**
     * Why the chosen repository did not become a project: the reason of a refused check, or that the copy failed.
     */
    public function importFailure(): string
    {
        $import = $this->import();

        foreach ($import->refusal as $reason) {
            return $reason->words($import->repository, $import->branch->getOrElse(''));
        }

        return __('integrations.pages.setups.github_connecting.failed_text');
    }

    /**
     * Where the step goes once the import has a project: that project, and otherwise the repositories.
     *
     * @return Option<string>
     */
    public function importedProjectId(): Option
    {
        $import = $this->import();

        if ($import->check_status->is(ImportCheck::Passed)) {
            return new Some($import->project_id->get());
        }

        return new None();
    }

    /**
     * The broadcasts after which the import of the chosen repository may stand further.
     *
     * @return list<string>
     */
    public function importEvents(): array
    {
        $projects = $this->importedProjectId()
            ->map(static fn (string $projectId): array => [RecordReference::to(Project::class, $projectId)])
            ->getOrElse([]);

        return DataResolver::broadcastNamesAt([RepositoryImportEvent::class, ProjectEvent::class], $projects);
    }

    /**
     * How far the project of the import keeps that it came.
     */
    private function statusOf(RepositoryImport $import): ImportStatus
    {
        return $this->statuses->statusOf($import->project_id->get(), $import->fill_operation_id->get());
    }

    /**
     * What the setup keeps of its GitHub account; not found before it made one.
     */
    private function kept(): SetupGithubData
    {
        return SetupGithubData::fromSession($this->request->session())->getOrCall(static fn (): never => abort(404));
    }

    /**
     * The steps of the import of the chosen repository, each with where it stands: the folder, then the clone.
     *
     * @return list<StepLineData>
     */
    public function importSteps(): array
    {
        $import = $this->import();

        if (! $import->check_status->is(ImportCheck::Passed)) {
            return [StepLineData::from([
                'label' => __('integrations.pages.setups.github_connecting.check_step'),
                'status' => $import->check_status->is(ImportCheck::Checking) ? StepStatus::Current : StepStatus::Failed,
            ])];
        }

        $status = $this->statusOf($import);
        $folderLabel = __('integrations.pages.setups.github_connecting.folder_step');

        $cloneLabel = __('integrations.pages.setups.github_connecting.clone_step', [
            'repository' => $import->repository,
        ]);

        return [
            StepLineData::from([
                'label' => $folderLabel,
                'status' => self::folderStateOf($import, $status),
            ]),
            StepLineData::from([
                'label' => $cloneLabel,
                'status' => self::cloneStateOf($import, $status),
            ]),
        ];
    }

    /**
     * Where preparing the import's folder stands: done once the clone started or the import is cloned.
     */
    private static function folderStateOf(RepositoryImport $import, ImportStatus $status): StepStatus
    {
        if ($import->hasStartedCloning() || $status->is(ImportStatus::Filled)) {
            return StepStatus::Done;
        }

        if ($status->is(ImportStatus::Failed)) {
            return StepStatus::Failed;
        }

        return StepStatus::Current;
    }

    /**
     * Where cloning the repository stands: still to come until its folder is ready.
     */
    private static function cloneStateOf(RepositoryImport $import, ImportStatus $status): StepStatus
    {
        if ($status->is(ImportStatus::Filled)) {
            return StepStatus::Done;
        }

        if (! $import->hasStartedCloning()) {
            return StepStatus::Waiting;
        }

        if ($status->is(ImportStatus::Failed)) {
            return StepStatus::Failed;
        }

        return StepStatus::Current;
    }
}
