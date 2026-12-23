<?php

declare(strict_types=1);

namespace Domain\Notifications\Automation;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What an automation notifies someone of, beside its own name; it may be empty.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final class AutomatedNoticeData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Present, Max(2000)]
        public readonly string $text,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
