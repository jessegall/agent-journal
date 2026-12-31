<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Which automations were made from examples together, and the version each had then.
 */
final class UndoExampleAutomationsData extends CommandData
{
    /**
     * @param  list<string>  $automationIds
     * @param  int  $version
     */
    public function __construct(
        #[Min(1), Max(CreateExampleAutomationsData::EXAMPLE_LIMIT)]
        public readonly array $automationIds,
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $automationIds
     * @param  int  $version
     * @return static
     */
    public static function new(array $automationIds, int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
