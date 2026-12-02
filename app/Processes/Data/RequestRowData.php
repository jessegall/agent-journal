<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\CommandRules\Models\CommandRequest;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command request in the review list: what it holds, why, and where it stands.
 */
#[TypeScript]
final class RequestRowData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $operation,
        public readonly string $line,
        public readonly string $pauseReason,
        public readonly string $state,
        public readonly string $next,
        public readonly string $href,
    ) {}

    public static function fromRequest(CommandRequest $request, string $href): self
    {
        return new self(
            $request->id,
            $request->operation,
            $request->source_excerpt,
            $request->pause_reason->value,
            $request->status->value,
            $request->next_step->command,
            $href,
        );
    }
}
