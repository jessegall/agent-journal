<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One problem as a console row shows it: its safe words, its close, and where it was handed for help;
 * every link is a verified internal route.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemListItemData extends Data
{
    #[Computed]
    public ProblemSeverity $severity {
        get => $this->observation->severity;
    }

    #[Computed]
    public string $source {
        get => $this->observation->source;
    }

    #[Computed]
    public string $title {
        get => $this->observation->title;
    }

    #[Computed]
    public string $reason {
        get => $this->observation->reason;
    }

    #[Computed]
    public string $advice {
        get => $this->observation->advice;
    }

    #[Computed]
    public string|null $command {
        get => $this->observation->command;
    }

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ProblemObservation $observation,
        public readonly int $version,
        public readonly ProblemStatus $status,
        public readonly string $since,
        public readonly string|null $closedAt,
        public readonly string|null $closedReason,
        public readonly string|null $recipient,
        public readonly string|null $handoffUrl,
        public readonly bool $hasHelp,
        public readonly bool $isRecipientRead,
        public readonly string|null $repairResult = null,
    ) {}
}
