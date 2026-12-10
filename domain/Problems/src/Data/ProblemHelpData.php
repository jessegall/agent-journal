<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the Ask for help picker: the agents that match, and the start choices once a new agent is chosen.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemHelpData extends Data
{
    /**
     * @param  list<ProblemRecipientData>  $recipients
     */
    public function __construct(
        #[DataCollectionOf(ProblemRecipientData::class)]
        public readonly array $recipients,
        public readonly string|null $next = null,
        public readonly string|null $previous = null,
    ) {}
}
