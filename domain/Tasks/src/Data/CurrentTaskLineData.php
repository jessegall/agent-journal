<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task another agent of the chat works on, such as a child agent: whose it is, its number and its title.
 */
#[TypeScript]
final class CurrentTaskLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $agentName
     * @param  int  $number
     * @param  string  $title
     * @param  string  $href
     * @param  Option<string>  $startedAt  none for one started before the journal kept it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $agentName,
        public readonly int $number,
        public readonly string $title,
        public readonly string $href,
        public readonly Option $startedAt,
    ) {}
}
