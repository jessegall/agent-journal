<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\UserAccess;

#[Handles(RenewRepositoryImportCommand::class)]
final readonly class RenewRepositoryImportHandler extends CommandHandler
{
    public function __construct(private UserAccess $access) {}

    /**
     * The import of the same branch, which clones its newest commit with the account the project uses now.
     */
    public function handle(
        RenewRepositoryImportCommand $command,
        RepositoryImport $import,
        Actor $actor,
        RenewRepositoryImportData $data,
    ): RepositoryImport {
        $projectId = $import->project_id->get();

        $account = ProjectGithubAccount::query()->forProject($projectId)->option()
            ->flatMap(static fn (ProjectGithubAccount $chosen): Option => $chosen->findAccount())
            ->getOrElse($import->account);

        $this->access->permitFor($actor, $account);

        return $import->renewFor($account, $actor, $data);
    }
}
