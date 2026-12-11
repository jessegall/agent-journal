<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\GithubClient;
use Generator;

#[Handles(CreateRepositoryImportCommand::class)]
final readonly class CreateRepositoryImportHandler extends CommandHandler
{
    public function __construct(private GithubClient $github, private SecretStorage $secrets) {}

    /**
     * Checks the account can read the repository, creates the import and yields the job that clones it.
     *
     * @return Generator<int, CloneRepository, mixed, RepositoryImport>
     */
    public function handle(IntegrationAccount $account, Actor $actor, CreateRepositoryImportData $data): Generator
    {
        $token = $this->secrets->open($account->secretReference(), $account->secretOwner());

        $this->github->assertReadable($token, $data->repository);

        $import = RepositoryImport::create($account, $actor, $data);

        yield new CloneRepository($import->id);

        return $import;
    }
}
