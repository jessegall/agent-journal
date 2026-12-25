<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something the agents of a chat work with there, and how far they may go with it.
 */
#[TypeScript]
final class AgentAccessLineData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line
     * @param  Option<PageActionData>  $action  what lets them do less with it; none where the viewer cannot
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly Option $action = new None(),
    ) {}
}
