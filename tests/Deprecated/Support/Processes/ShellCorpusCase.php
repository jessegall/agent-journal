<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Deprecated\Processes\Enums\ShellDialect;
use Spatie\LaravelData\Data;
use Tests\Deprecated\Support\Processes\ShellCorpusExpectation;

/**
 * One case of the portable shell corpus: the line, its dialect, the inputs it came from and what it is frozen to read
 * as.
 */
final class ShellCorpusCase extends Data
{
    /**
     * @param  list<array<string, mixed>>  $origins
     */
    public function __construct(
        public readonly string $id,
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly array $origins,
        public readonly ShellCorpusExpectation $expected,
    ) {}
}
