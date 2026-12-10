<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Support\ShareListSelection;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The filters of the owner's list of shares as the page shows and sends them: a state, sent as state and left out when
 * none is chosen, and a root type, a gateway configuration, an expiry date and the id the page starts after, each null
 * when not set.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareFiltersData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly string|null $rootType = null,
        #[Ulid]
        public readonly string|null $gateway = null,
        #[Date]
        public readonly string|null $expiresBefore = null,
        #[Ulid]
        public readonly string|null $after = null,
        #[MapInputName('state')]
        public readonly ShareStatus|Optional $status = new Optional(),
    ) {}

    public function toFilters(): ShareListSelection
    {
        $status = $this->status instanceof ShareStatus ? $this->status : null;
        $expiresBefore = $this->expiresBefore();

        return new ShareListSelection(
            $status,
            $this->rootType,
            $this->gateway,
            $expiresBefore,
            $this->after,
        );
    }

    private function expiresBefore(): CarbonImmutable|null
    {
        if ($this->expiresBefore === null) {
            return null;
        }

        return CarbonImmutable::parse($this->expiresBefore);
    }
}
