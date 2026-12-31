<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Models\RepositoryImport;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the access check of a chosen repository stands: none before one was chosen.
 */
#[TypeScript]
final class RepositoryCheckData extends JournalData
{
    public function __construct(
        public readonly NextStepData $nextStep,
        public readonly string $status = 'none',
        public readonly string $repository = '',
        public readonly string $failure = '',
    ) {}

    /**
     * How the check of the import stands, with the step after it once it passed.
     */
    public static function of(RepositoryImport $import, NextStepData $passed): self
    {
        $failure = $import->refusal
            ->map(static fn (CheckRefusal $reason): string => $reason->words($import->repository, $import->branch))
            ->getOrElse('');

        return self::from([
            'nextStep' => $passed,
            'status' => $import->check_status->value,
            'repository' => $import->repository,
            'failure' => $failure,
        ]);
    }
}
