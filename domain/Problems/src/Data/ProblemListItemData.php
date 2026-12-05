<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One problem as a console row shows it: its safe words, its close, and where it was handed for help;
 * every link is a verified internal route.
 */
#[TypeScript]
final class ProblemListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly ProblemSeverity $severity,
        public readonly ProblemStatus $status,
        public readonly string $source,
        public readonly string $since,
        public readonly string $title,
        public readonly string $reason,
        public readonly string $advice,
        public readonly string|null $command,
        public readonly string|null $closedAt,
        public readonly string|null $closedReason,
        public readonly string|null $recipient,
        public readonly string|null $conversationUrl,
        public readonly bool $hasHelp,
        public readonly bool $isRecipientRead,
        public readonly string|null $repairResult,
    ) {}
}
