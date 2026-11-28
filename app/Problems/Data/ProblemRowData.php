<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One problem as a console row shows it: its safe words, its remedy when the journal has one, its repair, its
 * close, and where it was handed for help; every link is a verified internal route.
 */
#[TypeScript]
final class ProblemRowData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly int $version,
        public readonly ProblemSeverity $severity,
        public readonly ProblemStatus $status,
        public readonly string $source,
        public readonly string $since,
        public readonly string $title,
        public readonly string $reason,
        public readonly string $advice,
        public readonly ?string $command,
        public readonly ?string $remedy,
        public readonly ?string $unavailableReason,
        public readonly ?string $repairFailure,
        public readonly ?string $closedAt,
        public readonly ?string $closedReason,
        public readonly ?string $recipient,
        public readonly ?string $chatUrl,
        public readonly ?string $hostsUrl,
        public readonly bool $helpAvailable,
        public readonly bool $recipientRead,
        public readonly ?string $repairAction,
        public readonly ?string $repairTrigger,
        public readonly ?string $repairResult,
    ) {}
}
