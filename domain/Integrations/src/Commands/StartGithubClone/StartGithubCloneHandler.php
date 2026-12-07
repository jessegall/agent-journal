<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Projects\Contracts\ProjectCheckoutStore;
use App\Projects\Dtos\Support\ProjectCloneRequest;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\ReadGithubClone;

#[RunContext(CommandEntry::DriverWorker, 'repository clone')]
final readonly class StartGithubCloneHandler extends IntegrationCommandHandler
{
    public function __construct(private ProjectCheckoutStore $checkouts) {}

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(StartGithubCloneCommand $command): void
    {
        $importId = $command->importId;

        $import = ReadGithubClone::forId($importId);

        if ($import === null) {
            throw GithubImportRefused::ended($importId);
        }

        $import->startCloning($command->credentialDigest);

        $generation = $command->generation;

        if ($generation !== null) {
            $this->queueClone($import, $generation);
        }
    }

    private function queueClone(GithubImport $import, string $generation): void
    {
        $request = new ProjectCloneRequest($import->export_id, $import->id, $generation);
        $runId = $this->checkouts->cloneInto($request);
        $import->followClone($runId, $generation);
    }
}
