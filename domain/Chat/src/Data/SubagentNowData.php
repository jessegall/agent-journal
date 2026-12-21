<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Core\Agents\Dto\SubagentProgress;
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
     * @param  Icon  $icon
     * @param  string  $line
     * @param  Option<string>  $text  the last it wrote; none when it wrote nothing yet
     * @param  Option<string>  $runningSince  since when its tool runs; none while no tool does
     */
    public function __construct(
        public readonly SubagentStatus $status,
        public readonly Icon $icon,
        public readonly string $line,
        public readonly Option $text = new None(),
        public readonly Option $runningSince = new None(),
    ) {}

    /**
     * Why a subagent that is still wrote no report.
     */
    public static function ofStill(SubagentProgress $progress): self
    {
        $icon = $progress->status->isOver() ? Icon::Stop : Icon::Clock;

        return new self($progress->status, $icon, $progress->label());
    }
}
