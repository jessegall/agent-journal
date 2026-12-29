<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of one driver's models, under its mark.
 */
#[TypeScript]
final class ModelLevelDriverData extends JournalData
{
    /**
     * @param  string  $driver
     * @param  DriverMarkData  $mark
     * @param  list<ModelLevelData>  $levels
     */
    public function __construct(
        public readonly string $driver,
        public readonly DriverMarkData $mark,
        public readonly array $levels,
    ) {}
}
