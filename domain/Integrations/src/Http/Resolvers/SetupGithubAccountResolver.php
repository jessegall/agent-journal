<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\RepositoryCheckData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;

/**
 * The GitHub account and the import the setup is connecting, read from the session.
 */
#[Scoped]
final readonly class SetupGithubAccountResolver
{
    public function __construct(
        private Request $request,
        private CurrentActor $current,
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
        $kept = $this->kept();
        $account = RecordReference::to(IntegrationAccount::class, $kept->accountId);

        return DataResolver::broadcastNamesAt([IntegrationAccountEvent::class], [$account]);
    }

    /**
     * How the access check of the repository last chosen stands, and the step after it once it passed.
     */
    public function check(NextStepData $passed): RepositoryCheckData
    {
        $none = RepositoryCheckData::from(['nextStep' => $passed]);

        return $this->chosenImport()->map(static fn (RepositoryImport $import): RepositoryCheckData => RepositoryCheckData::of(
            $import,
            $passed,
        ))->getOrElse($none);
    }

    /**
     * The broadcasts after which the access check may have ended.
     *
     * @return list<string>
     */
    public function checkEvents(): array
    {
        return DataResolver::broadcastNamesAt([RepositoryImportEvent::class], []);
    }

    /**
     * The project of the repository last chosen; none until its access check passed.
     *
     * @return Option<string>
     */
    public function importedProjectId(): Option
    {
        return $this->chosenImport()
            ->filter(static fn (RepositoryImport $import): bool => $import->check_status->is(ImportCheck::Passed))
            ->map(static fn (RepositoryImport $import): string => $import->project_id->get());
    }

    /**
     * The import of the repository last chosen; none before one was.
     *
     * @return Option<RepositoryImport>
     */
    private function chosenImport(): Option
    {
        return SetupGithubData::fromSession($this->request->session())
            ->flatMap(static fn (SetupGithubData $kept): Option => $kept->importId)
            ->map(fn (string $importId): RepositoryImport => $this->account()->getImport($importId));
    }

    /**
     * What the setup keeps of its GitHub account; not found before it made one.
     */
    private function kept(): SetupGithubData
    {
        return SetupGithubData::fromSession($this->request->session())->getOrCall(static fn (): never => abort(404));
    }
}
