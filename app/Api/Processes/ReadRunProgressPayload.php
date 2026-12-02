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
 * Asks how far an admitted run is, as the observer that waits on it reads it without disclosing any output.
 *
 * @implements ApiPayload<RunProgress>
 */
#[Endpoint('processes/runs/{processRun}/progress', 'POST', RunProgress::class, ApiEffect::Read)]
final class ReadRunProgressPayload extends Data implements ApiPayload
{
    public function __construct(
        #[InPath, FromRouteParameterProperty('processRun', 'id')]
        public readonly string $processRun,
    ) {}
}
