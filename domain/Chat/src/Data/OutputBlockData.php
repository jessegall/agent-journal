<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Processes\Enums\OutputStream;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Lines one stream printed in a row, and whether the last of them still waits for its newline, so a later read gives
 * it again whole.
 */
#[TypeScript]
final class OutputBlockData extends Data
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly OutputStream $stream,
        public readonly array $lines,
        public readonly bool $isLastLineOpen,
    ) {}
}
