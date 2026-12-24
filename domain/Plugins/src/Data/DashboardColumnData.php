<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\DashboardValueType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A column of a table; its type says how its values stand and sort.
 */
#[TypeScript]
final class DashboardColumnData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  DashboardValueType  $type
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly DashboardValueType $type = DashboardValueType::Text,
    ) {}
}
