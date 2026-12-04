<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ConsoleStream;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last lines one command printed, the stream they came from (combined when it wrote to both), and whether earlier
 * lines were left out.
 */
#[TypeScript]
final class TerminalOutputData extends Data
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly array $lines,
        public readonly bool $isTruncated,
        public readonly ConsoleStream $stream,
    ) {}
}
