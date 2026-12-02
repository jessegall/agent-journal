<?php

declare(strict_types=1);

namespace Domain\Documents\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Data\ApiAccepted;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * Asks to change a report, which is always refused: a report is a snapshot of one moment.
 *
 * @implements ApiPayload<ApiAccepted>
 */
#[Endpoint('reports/edit', 'POST', ApiAccepted::class, ApiEffect::Read)]
final class EditReportPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(32)]
        public readonly string $number,
    ) {}
}
