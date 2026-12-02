<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Profiles\Data\DelegationPolicy;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a job was admitted with, kept once on the job so a replacement session is judged against the same: the numbered
 * profile revision, the account, driver, model and effort, and what the child may delegate in turn.
 */
#[MapName(SnakeCaseMapper::class)]
final class AdmittedSubagentPolicy extends Data
{
    public function __construct(
        public readonly string $profileKey,
        public readonly int $profileRevision,
        public readonly string $accountId,
        public readonly string $driver,
        public readonly string $model,
        public readonly string $effort,
        public readonly DelegationPolicy $delegation,
    ) {}
}
