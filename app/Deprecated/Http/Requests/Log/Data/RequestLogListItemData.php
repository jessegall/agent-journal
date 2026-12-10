<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Data;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Http\Requests\Log\Dtos\Support\RequestLogLine;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One request as a row of the log: when it came in, what it asked, how it was answered, how long it took and who
 * asked; made straight from its log entry.
 *
 * @deprecated
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class RequestLogListItemData extends Data
{
    use HydratesComputedModelValue;

    #[Computed]
    public string $method {
        get => $this->requestLine->method;
    }

    #[Computed]
    public string $path {
        get => $this->requestLine->path;
    }

    #[Computed]
    public string|null $routeName {
        get => $this->requestLine->routeName;
    }

    #[Computed]
    public int $status {
        get => $this->requestLine->status;
    }

    #[Computed]
    public int $durationMs {
        get => $this->requestLine->durationMs;
    }

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $createdAt,
        #[Hidden]
        public readonly RequestLogLine $requestLine,
        public readonly string|null $actorType = null,
        #[Ulid]
        public readonly string|null $actorId = null,
    ) {}
}
