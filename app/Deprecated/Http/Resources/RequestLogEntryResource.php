<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resources;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A request log entry as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RequestLogEntryResource extends Resource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $id {
        get => $this->listItem->id;
    }

    #[Computed]
    public string $method {
        get => $this->listItem->method;
    }

    #[Computed]
    public string $path {
        get => $this->listItem->path;
    }

    #[Computed]
    public string|null $routeName {
        get => $this->listItem->routeName;
    }

    #[Computed]
    public int $status {
        get => $this->listItem->status;
    }

    #[Computed]
    public int $durationMs {
        get => $this->listItem->durationMs;
    }

    #[Computed]
    public string|null $actorType {
        get => $this->listItem->actorType;
    }

    #[Computed, Ulid]
    public string|null $actorId {
        get => $this->listItem->actorId;
    }

    #[Computed]
    public CarbonImmutable $createdAt {
        get => $this->listItem->createdAt;
    }

    public function __construct(
        #[Hidden]
        public readonly RequestLogListItemData $listItem,
        public readonly int $queriesRun,
        public readonly int $modelsLoaded,
        public readonly string|null $requestBody,
        public readonly bool $isRequestBodyCut,
        public readonly string|null $responseContentType,
        public readonly string|null $responseBody,
        public readonly bool $isResponseBodyCut,
    ) {}

}
