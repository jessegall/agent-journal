<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ResumeImportCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Jobs\WriteImportOutcome;
use Domain\Integrations\Models\RepositoryImport;
use Generator;

#[Handles(ResumeImportCheckCommand::class)]
final readonly class ResumeImportCheckHandler extends CommandHandler
{
    /**
     * The most tries a check gets before GitHub counts as out of reach.
     */
    private const int ATTEMPT_LIMIT = 3;

    /**
     * Starts the check again, or refuses the import once it had its tries.
     *
     * @param  RepositoryImport  $import
     * @return Generator<int, CheckRepositoryImport|WriteImportOutcome, mixed, RepositoryImport>
     */
    public function handle(RepositoryImport $import): Generator
    {
        if (! $import->check_status->is(ImportCheck::Checking)) {
            return $import;
        }

        if ($import->check_attempts >= self::ATTEMPT_LIMIT) {
            $import->refuseCheck(CheckRefusal::Unreachable);

            yield new WriteImportOutcome($import->id);

            return $import;
        }

        $import->countCheckAttempt();

        yield new CheckRepositoryImport($import->id);

        return $import;
    }
}
