<?php

declare(strict_types=1);

namespace App\Projects\Commands\StartProjectClone;

use Carbon\CarbonImmutable;
use App\Projects\ProjectCloneRuns;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Exceptions\GitReadRefused;
use App\Bus\Contracts\CommandHandler;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\Payloads\HostContainerRunsPayload;
use App\Models\Projects\ProjectImport;
use App\Projects\ProjectImportRuns;
use App\Values\HostInstructionSource;

/**
 * Places the clone of the import's current attempt on its host, once per delivery; an attempt no longer current, or
 * an import that ended, places nothing.
 */
final readonly class StartProjectCloneHandler implements CommandHandler
{
    public function __construct(private HostInstructions $instructions, private ProjectCloneRuns $runs) {}

    public function handle(StartProjectCloneCommand $command): void
    {
        $import = ProjectImport::findForAttempt($command->importId, $command->attempt);

        if ($import === null || $import->status->isTerminal()) {
            return;
        }

        try {
            $run = $this->runs->runOf($import, CarbonImmutable::now());
        } catch (GitReadRefused|IntegrationRefreshPending $refusal) {
            $import->recordFailure($refusal->getMessage());

            return;
        }

        $import->markCloning();

        $this->instructions->runContainers(
            $import->host_id,
            HostInstructionSource::keyed(ProjectImportRuns::keyOf($import->id, $import->attempt, $command->delivery)),
            HostContainerRunsPayload::from(['runs' => [$run]]),
        );
    }
}
