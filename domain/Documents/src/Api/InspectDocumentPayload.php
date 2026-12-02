<?php

declare(strict_types=1);

namespace Domain\Documents\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use Domain\Documents\Data\RecordInspection;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * Reads who edits a document, its attention, settlements, links and closes.
 *
 * @implements ApiPayload<RecordInspection>
 */
#[Endpoint('docs/inspect', 'POST', RecordInspection::class, ApiEffect::Read)]
final class InspectDocumentPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(32)]
        public readonly string $number,
    ) {}
}
