<?php

declare(strict_types=1);

namespace Domain\Documents\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use Domain\Documents\Data\DraftView;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * Reads the caller's open draft of a document.
 *
 * @implements ApiPayload<DraftView>
 */
#[Endpoint('docs/draft', 'POST', DraftView::class, ApiEffect::Read)]
final class ShowDraftPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(32)]
        public readonly string $number,
    ) {}
}
