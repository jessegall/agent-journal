<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\TestsRunOn;

/**
 * Where the owner lets the tests of the project run.
 */
final class ChangeProjectTestsData extends CommandData
{
    public function __construct(public readonly TestsRunOn $runsOn) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(TestsRunOn $runsOn): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
