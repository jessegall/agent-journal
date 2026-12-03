<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareListFilters;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The filters of the owner's list of shares as the page shows and sends them: a state, left out when none is chosen,
 * and a root type, a gateway configuration, an expiry date and the id the page starts after, each null when not set.
 */
#[TypeScript]
final class ShareFiltersData extends Data
{
    public function __construct(
        public readonly string|null $rootType,
        public readonly string|null $gateway,
        public readonly string|null $expiresBefore,
        public readonly string|null $after,
        public readonly ShareStatus|Optional $status = new Optional(),
    ) {}

    public function toFilters(): ShareListFilters
    {
        $status = $this->status instanceof ShareStatus ? $this->status : null;
        $expiresBefore = $this->expiresBefore();

        return new ShareListFilters(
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
