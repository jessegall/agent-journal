<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of one whole is done.
 */
#[TypeScript]
final class DashboardProgressData extends JournalData
{
    /**
     * @param  string  $label
     * @param  float|int  $value
     * @param  float|int  $of
     * @param  Option<DashboardTone>  $tone
     * @param  Option<string>  $open  the key of the page it opens
     */
    public function __construct(
        public readonly string $label,
        public readonly float|int $value,
        public readonly float|int $of,
        public readonly Option $tone = new None(),
        public readonly Option $open = new None(),
    ) {}
}
