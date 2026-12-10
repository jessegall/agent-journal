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
trait IncludesResultSource
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $segmentRunId {
        get => $this->resultSource->segmentRunId;
    }

    #[Computed, Ulid]
    public string $readerRevisionId {
        get => $this->resultSource->readerRevisionId;
    }

    #[Computed, Ulid]
    public string $ruleRevisionId {
        get => $this->resultSource->ruleRevisionId;
    }
}
