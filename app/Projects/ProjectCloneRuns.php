<?php

declare(strict_types=1);

namespace App\Projects;

use App\Connections\Exceptions\GitReadRefused;
use App\Connections\Integrations\ImportAccounts;
use App\Hosts\HelperContainerRunner;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * The clone run of an import's attempt: an anonymous import clones its public address, an import bound to an account
 * clones through the journal's relay under a lease issued for this attempt, after its binding is checked again.
 */
final readonly class ProjectCloneRuns
{
    public function __construct(
        private HelperContainerRunner $runs,
        private ImportAccounts $accounts,
        #[Config('journal.agents.session_journal_url')]
        private string $journalAddress,
    ) {}

    public function runOf(ProjectImport $import, CarbonImmutable $now): HostContainerRunPayload
    {
        foreach (ProjectImportBinding::findOfImport($import->id) as $row) {
            return $this->privateRunOf($import, $row, $now);
        }

        return $this->runs->importProject($import);
    }

    private function privateRunOf(
        ProjectImport $import,
        ProjectImportBinding $row,
        CarbonImmutable $now,
    ): HostContainerRunPayload {
        if ($this->journalAddress === '') {
            throw GitReadRefused::noJournalAddress();
        }

        $binding = $row->repository_binding;
        $this->accounts->recheck(ActorReference::fromStored($import->actor_type, $import->actor_id), $binding);
        $generation = IntegrationAccount::query()->findOrFail($binding->accountId)->generation;
        [$lease, $token] = GitTransferLease::create($import, $binding, $generation, $now);
        $relay = rtrim($this->journalAddress, '/')."/transfers/{$lease->id}/repository.git";

        return $this->runs->importPrivateProject($import, $relay, $token);
    }
}
