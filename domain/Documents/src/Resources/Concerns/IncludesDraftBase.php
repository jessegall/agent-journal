<?php

declare(strict_types=1);

namespace Domain\Documents\Resources\Concerns;

use App\Data\Concerns\HydratesComputedModelValue;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesDraftBase
{
    use HydratesComputedModelValue;

    #[Computed, Ulid]
    public string $documentId {
        get => $this->draftBase->documentId;
    }

    #[Computed]
    public int $baseRevisionNumber {
        get => $this->draftBase->baseRevisionNumber;
    }
}
