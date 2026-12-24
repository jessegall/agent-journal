<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * What the agent a draft is left to has to know of the user.
 */
final class HandAutomationDraftData extends CommandData
{
    /**
     * @param  string  $timezone  the time zone of the user, which a time is meant in
     */
    public function __construct(
        #[Rule('timezone:all_with_bc')]
        public readonly string $timezone,
    ) {}

    /**
     * The time zone, checked by its rule.
     */
    public static function new(string $timezone): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
