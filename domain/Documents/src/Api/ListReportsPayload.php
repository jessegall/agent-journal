<?php

declare(strict_types=1);

namespace Domain\Documents\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Enums\AttentionFilter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Lists reports by attention, one page or one search at a time.
 *
 * @implements ApiPayload<PublicationList>
 */
#[Endpoint('reports/list', 'POST', PublicationList::class, ApiEffect::Read)]
final class ListReportsPayload extends Data implements ApiPayload
{
    public function __construct(
        public readonly AttentionFilter $attention = AttentionFilter::Active,
        #[Min(1)]
        public readonly int $page = 1,
        #[Max(200)]
        public readonly string|null $query = null,
        #[Ulid]
        public readonly string|null $after = null,
    ) {}
}
