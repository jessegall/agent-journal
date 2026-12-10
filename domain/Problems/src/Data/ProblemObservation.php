<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Carbon\CarbonImmutable;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a source saw of one subject: the safe words the console shows and the facts its fingerprint is made of.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemObservation extends Data
{
    public function __construct(
        public readonly ProblemSubject $subject,
        public readonly ProblemSeverity $severity,
        public readonly string $source,
        public readonly CarbonImmutable $since,
        public readonly string $title,
        public readonly ProblemReason $reasonCode,
        public readonly string $reason,
        public readonly string $advice,
        public readonly string|null $command = null,
        public readonly string|null $targetRelease = null,
    ) {}

    /**
     * The same problem seen again keeps its fingerprint: the clock, the title and the source label are left out.
     */
    public function digest(): string
    {
        $fields = json_encode([
            $this->subject->key(),
            $this->severity->value,
            $this->reasonCode->value,
            $this->reason,
            $this->advice,
            $this->command,
            $this->targetRelease,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $fields);
    }
}
