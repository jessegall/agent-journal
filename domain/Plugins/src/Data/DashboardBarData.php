<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One bar of a dashboard.
 */
#[TypeScript]
final class DashboardBarData extends JournalData
{
    /**
     * @param  string  $label
     * @param  float|int  $value
     * @param  Option<string>  $note
     * @param  Option<string>  $open  the key of the page it opens
     */
    public function __construct(
        public readonly string $label,
        public readonly float|int $value,
        public readonly Option $note = new None(),
        public readonly Option $open = new None(),
    ) {}
}
