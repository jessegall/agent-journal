<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The one-time code and the token an account is connected with.
 */
final class UpdateIntegrationAccountData extends JournalData
{
    public function __construct(
        #[Max(100)]
        public readonly string $code,
        #[Max(255)]
        #[SensitiveParameter]
        public readonly string $token,
    ) {}
}
