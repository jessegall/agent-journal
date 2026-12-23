<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Whether an automation is to be on, and the version its switch was shown for.
 */
final class SwitchAutomationData extends CommandData
{
    public function __construct(
        public readonly bool $isOn,
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $isOn, int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
