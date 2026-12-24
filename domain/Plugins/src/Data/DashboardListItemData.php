<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a list.
 */
#[TypeScript]
final class DashboardListItemData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $note
     * @param  Option<DashboardTone>  $tone
     * @param  Option<string>  $open  the key of the page it opens
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $note = new None(),
        public readonly Option $tone = new None(),
        public readonly Option $open = new None(),
    ) {}
}
