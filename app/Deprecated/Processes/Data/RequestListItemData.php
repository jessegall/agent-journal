<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Models\ShellRequest;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command request in the review list: what it holds, why, and where it stands.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly string $line,
        public readonly RequestPauseReason $pauseReason,
        public readonly string $state,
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
            'state' => $requestResource->status->value,
            'next' => $request->next_step->command,
            'href' => $href,
        ]);
    }
}
