<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The request to run an automation now, whose key is the same however often its button is pressed for one run.
 */
final class RunNowData extends CommandData
{
    public function __construct(
        #[Max(CreateAutomationData::REQUEST_KEY_LIMIT)]
        public readonly string $requestKey,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $requestKey): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
