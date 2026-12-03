<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A request log entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RequestLogEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $method,
        public readonly string $path,
        public readonly string|null $routeName,
        public readonly int $status,
        public readonly int $durationMs,
        public readonly int $queriesRun,
        public readonly int $modelsLoaded,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly string|null $requestBody,
        public readonly bool $isRequestBodyCut,
        public readonly string|null $responseContentType,
        public readonly string|null $responseBody,
        public readonly bool $isResponseBodyCut,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
