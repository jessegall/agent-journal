<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Models\ShellRequest;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command request in the review list: what it holds, why, and where it stands.
 */
#[TypeScript]
final class RequestRowData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly string $line,
        public readonly RequestPauseReason $pauseReason,
        public readonly RequestStatus $state,
        public readonly string $next,
        public readonly string $href,
    ) {}

    public static function fromRequest(ShellRequest $request, string $href): self
    {
        $requestResource = $request->asResource();

        return self::from([
            'id' => $requestResource->id,
            'operation' => $requestResource->operation,
            'line' => $requestResource->sourceExcerpt,
            'pauseReason' => $requestResource->pauseReason,
            'state' => $requestResource->status,
            'next' => $request->next_step->command,
            'href' => $href,
        ]);
    }
}
