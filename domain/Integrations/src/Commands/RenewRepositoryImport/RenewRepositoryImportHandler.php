<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\UserAccess;

#[Handles(RenewRepositoryImportCommand::class)]
final readonly class RenewRepositoryImportHandler extends CommandHandler
{
    public function __construct(private RepositoryPreviewReader $previews, private UserAccess $access) {}

    /**
     * The import of the branch as it is now, which clones with the account the project uses now.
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

        $permit = $this->access->permitForProject($actor, $account, $projectId);
        $preview = $this->previews->previewOf($permit, $import->repository, new Some($import->branch));

        return $import->renewFor($account, $actor, $preview, $data);
    }
}
