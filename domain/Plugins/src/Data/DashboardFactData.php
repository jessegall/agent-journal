<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\DashboardValueType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A label with its words.
 */
#[TypeScript]
final class DashboardFactData extends JournalData
{
    /**
     * @param  string  $label
     * @param  float|int|string  $value
     * @param  DashboardValueType  $type
     */
    public function __construct(
        public readonly string $label,
        public readonly float|int|string $value,
        public readonly DashboardValueType $type = DashboardValueType::Text,
    ) {}
}
