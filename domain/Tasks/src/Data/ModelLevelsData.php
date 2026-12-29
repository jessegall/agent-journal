<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The level of each model of the signed-in drivers, with the words for the levels from the lowest.
 */
#[TypeScript]
final class ModelLevelsData extends JournalData
{
    /**
     * @param  list<ModelLevelDriverData>  $drivers
     * @param  list<string>  $words
     */
    public function __construct(public readonly array $drivers, public readonly array $words) {}
}
