<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Data\StepLineData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Enums\StepStatus;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The GitHub account and the import the setup is connecting, read from the session.
 */
final readonly class SetupGithubAccountResolver
{
    public function __construct(private Request $request) {}

    /**
     * The setup's account; not found before the setup made one.
     */
    public function account(): IntegrationAccount
    {
        $accountId = $this->kept()->accountId;

        return IntegrationAccount::query()->findOrFail($accountId);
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
     * How far the import of the chosen repository came: cloning while it waits, else its status.
     */
    public function importStatus(): string
    {
        $status = $this->import()->status;

        if ($status->is(RepositoryImportStatus::Waiting)) {
            return 'cloning';
        }

        return $status->value;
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
        $folderLabel = __('integrations.pages.setups.github_connecting.folder_step');

        $cloneLabel = __('integrations.pages.setups.github_connecting.clone_step', [
            'repository' => $import->repository,
        ]);

        return [
            StepLineData::from([
                'label' => $folderLabel,
                'status' => self::folderStateOf($import),
            ]),
            StepLineData::from([
                'label' => $cloneLabel,
                'status' => self::cloneStateOf($import),
            ]),
        ];
    }

    /**
     * Where preparing the import's folder stands: done once the clone started or the import is cloned.
     */
    private static function folderStateOf(RepositoryImport $import): StepStatus
    {
        if ($import->hasStartedCloning() || $import->status->is(RepositoryImportStatus::Cloned)) {
            return StepStatus::Done;
        }

        if ($import->hasFailed()) {
            return StepStatus::Failed;
        }

        return StepStatus::Current;
    }

    /**
     * Where cloning the repository stands: still to come until its folder is ready.
     */
    private static function cloneStateOf(RepositoryImport $import): StepStatus
    {
        if ($import->status->is(RepositoryImportStatus::Cloned)) {
            return StepStatus::Done;
        }

        if (! $import->hasStartedCloning()) {
            return StepStatus::Waiting;
        }

        if ($import->hasFailed()) {
            return StepStatus::Failed;
        }

        return StepStatus::Current;
    }
}
