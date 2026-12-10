<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * The one-time code and the token an account is connected with.
 */
final class UpdateIntegrationAccountData extends Data
{
    public function __construct(
        #[Max(100)]
        public readonly string $code,
        #[SensitiveParameter]
        #[Max(255)]
        public readonly string $token,
    ) {}
}
