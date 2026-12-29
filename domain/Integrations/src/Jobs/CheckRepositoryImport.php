<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Integrations\Commands\PassImportCheck\PassImportCheckCommand;
use Domain\Integrations\Commands\RefuseImportCheck\RefuseImportCheckCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\WorkAccess;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reads the repository of a new import at GitHub with its account, and passes or refuses it.
 */
final class CheckRepositoryImport implements Job, ShouldQueue
{
    public int $tries = 1;

    public string $connection = 'long';

    public function __construct(public readonly string $importId) {}

    /**
     * Checks as whoever asked for the import; one that is checked already is left alone.
     */
    public function handle(
        CurrentActor $current,
        WorkAccess $access,
        RepositoryPreviewReader $previews,
        CommandBus $commands,
    ): void {
        foreach (RepositoryImport::findById($this->importId) as $import) {
            if ($import->check_status->is(ImportCheck::Checking)) {
                $current->actingAs($import->actor_id, fn () => self::check($import, $access, $previews, $commands));
            }
        }
    }

    /**
     * Reads the repository now and records what came of it.
     */
    private static function check(
        RepositoryImport $import,
        WorkAccess $access,
        RepositoryPreviewReader $previews,
        CommandBus $commands,
    ): void {
        try {
            $permit = $access->permitForImport($import);
            $preview = $previews->previewOf($permit, $import->repository, $import->branch)->at($import->commit);

            $commands->dispatch(new PassImportCheckCommand($import->id, $preview));
        } catch (DomainRefusal $refusal) {
            $commands->dispatch(new RefuseImportCheckCommand($import->id, CheckRefusal::of($refusal)));
        }
    }
}
