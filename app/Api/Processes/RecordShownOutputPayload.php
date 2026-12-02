<?php

declare(strict_types=1);

namespace App\Api\Processes;

use App\Api\Attributes\Endpoint;
use App\Api\Attributes\InPath;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\FromRouteParameterProperty;
use Spatie\LaravelData\Data;

/**
 * Records that the caller was shown every byte a run printed, as a foreground run's shell shows its agent.
 *
 * @implements ApiPayload<ShownOutputRecorded>
 */
#[Endpoint('processes/runs/{processRun}/output/shown', 'POST', ShownOutputRecorded::class, ApiEffect::Read)]
final class RecordShownOutputPayload extends Data implements ApiPayload
{
    public function __construct(
        #[InPath, FromRouteParameterProperty('processRun', 'id')]
        public readonly string $processRun,
    ) {}
}
