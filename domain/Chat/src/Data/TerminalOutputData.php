<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last lines one command printed, and whether earlier lines were left out.
 */
#[TypeScript]
final class TerminalOutputData extends Data
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly string $runId,
        public readonly array $lines,
        public readonly bool $isTruncated,
    ) {}
}
