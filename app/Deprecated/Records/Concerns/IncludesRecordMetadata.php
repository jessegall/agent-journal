<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Data\Concerns\HydratesComputedModelValue;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesRecordMetadata
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $id {
        get => $this->recordMetadata->id;
    }

    #[Computed]
    public CarbonImmutable|null $createdAt {
        get => $this->recordMetadata->createdAt;
    }

    #[Computed]
    public CarbonImmutable|null $updatedAt {
        get => $this->recordMetadata->updatedAt;
    }
}
