<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Resources\Concerns;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesReaderRequest
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $projectId {
        get => $this->readerRequest->projectId;
    }

    #[Computed, Ulid]
    public string $shellRequestId {
        get => $this->readerRequest->shellRequestId;
    }
}
