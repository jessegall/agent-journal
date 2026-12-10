<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Models\ShellRequest;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One segment of an explained line the journal will not run yet: its node, the stable code of why, the canonical
 * operation, and, once explain opened it, the command request that holds it with its state and next allowed command.
 *
 * @deprecated
 */
#[TypeScript]
final class HeldSegmentData extends Data
{
    public function __construct(
        public readonly int $node,
        public readonly string $code,
        public readonly string $operation,
        public readonly string $pauseReason,
        #[Ulid]
        public readonly string $requestId = '',
        public readonly string $requestState = '',
        public readonly string $next = '',
    ) {}

    /**
     * The same held segment, now with the command request that holds its work.
     */
    public function heldIn(ShellRequest $request): self
    {
        return clone ($this, [
            'requestId' => $request->id,
            'requestState' => $request->status->value,
            'next' => $request->next_step->command,
        ]);
    }
}
