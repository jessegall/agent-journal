<?php

declare(strict_types=1);

namespace Domain\Reporting\Resources;

use Carbon\CarbonImmutable;
use Domain\Reporting\Enums\ReporterRunStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One run of the reporter as the browser sees it: the window it read and the report it filed, if any yet.
 *
 * @deprecated
 */
#[TypeScript]
final class ReporterRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $windowFrom,
        public readonly CarbonImmutable $windowUntil,
        public readonly ReporterRunStatus $status,
        #[Ulid]
        public readonly string|null $reportId = null,
    ) {}
}
