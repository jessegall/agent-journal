<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which requests of the log to read: the filters the page shows, and the oldest request already read when the next
 * older page is asked for.
 *
 * @deprecated
 */
#[TypeScript]
final class RequestLogPageInput extends Data
{
    public function __construct(
        #[Between(1, 5)]
        public readonly int|null $statusClass = null,
        #[Max(10)]
        public readonly string|null $method = null,
        #[Max(200)]
        public readonly string|null $search = null,
        #[Max(64)]
        public readonly string|null $actorType = null,
        public readonly bool $isSlowOnly = false,
        #[Ulid]
        public readonly string|null $beforeId = null,
    ) {}
}
