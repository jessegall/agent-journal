<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A version in the history of an integration.
 */
#[TypeScript]
final class IntegrationVersionLineData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $title
     * @param  string  $change  what differs from the version before
     * @param  string  $credit  who proposed it and who approved it
     * @param  string  $at
     * @param  Option<PageActionData>  $undo  only on the newest, for the owner
     */
    public function __construct(
        public readonly int $number,
        public readonly string $title,
        public readonly string $change,
        public readonly string $credit,
        public readonly string $at,
        public readonly Option $undo,
    ) {}
}
