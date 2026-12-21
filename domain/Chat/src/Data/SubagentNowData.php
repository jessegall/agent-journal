<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\SubagentStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a subagent does now, or why it is still: the last it wrote, and one line in plain words.
 */
#[TypeScript]
final class SubagentNowData extends JournalData
{
    /**
     * @param  SubagentStatus  $status
     * @param  string  $label
     * @param  Option<string>  $line  the current or last activity, or what it waits for
     * @param  Option<string>  $text  the last it wrote; none when it wrote nothing yet
     * @param  Option<string>  $runningSince  since when its tool runs; none while no tool does
     */
    public function __construct(
        public readonly SubagentStatus $status,
        public readonly string $label,
        public readonly Option $line = new None(),
        public readonly Option $text = new None(),
        public readonly Option $runningSince = new None(),
    ) {}

}
