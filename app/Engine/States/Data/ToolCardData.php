<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The rules of an actor's states for its next tool, written down before it requests one: those of each frame, the top one
 * first.
 */
final class ToolCardData extends JournalData
{
    /**
     * @param  string  $runId  the run the rules hold for
     * @param  list<ToolFrameData>  $frames  only those that have rules
     * @param  array<string, ToolType>  $journalToolTypes  the tools of the journal that are of another sort, such as one that writes a file
     * @param  bool  $showsLines  whether the user sees the lines of a response too, in the terminal of the agent
     * @param  Option<string>  $refusalsTitle  what stands above the refusals when there is more than one
     * @param  Option<string>  $catchingUp  what a refusal says while PHP has yet to handle what could lift it
     * @param  bool  $isHeld  whether the agent is held to talking, so no tool goes on while the card does not hold
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[DataCollectionOf(ToolFrameData::class)]
        public readonly array $frames,
        public readonly array $journalToolTypes = [],
        public readonly bool $showsLines = false,
        public readonly Option $refusalsTitle = new None(),
        public readonly Option $catchingUp = new None(),
        public readonly bool $isHeld = false,
    ) {}
}
