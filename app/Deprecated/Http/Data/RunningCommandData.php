<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The latest tool call an agent displays, with its line, running status and change time.
 * Initial reads and pushed updates use the same shape.
 *
 * @deprecated
 */
#[TypeScript]
final class RunningCommandData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly string|null $line,
        public readonly bool $isRunning,
        #[MapInputName('changed_at_text')]
        public readonly string $changedAt,
    ) {}
}
