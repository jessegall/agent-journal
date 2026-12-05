<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One request as a row of the log: when it came in, what it asked, how it was answered, how long it took and who
 * asked; made straight from its log entry.
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class RequestLogListItemData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $createdAt,
        public readonly string $method,
        public readonly string $path,
        public readonly string|null $routeName,
        public readonly int $status,
        public readonly int $durationMs,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
    ) {}
}
