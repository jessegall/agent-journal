<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Inputs\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class SessionStartDetail extends Data
{
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $vendorSessionId,
        public readonly ContextStartType $source,
        public readonly string|null $transcriptPath = null,
    ) {}
}
