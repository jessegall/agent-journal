<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Shell\Models\ShellRequest;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command request in the review list: what it holds, why, and where it stands.
 */
#[TypeScript]
final class RequestRowData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly string $line,
        public readonly string $pauseReason,
        public readonly string $state,
        public readonly string $next,
        public readonly string $href,
    ) {}

    public static function fromRequest(ShellRequest $request, string $href): self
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
