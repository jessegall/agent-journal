<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\ToolRuleType;
use App\Engine\States\WalkResult;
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
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[DataCollectionOf(ToolFrameData::class)]
        public readonly array $frames,
        public readonly array $journalToolTypes = [],
        public readonly bool $showsLines = false,
    ) {}

    /**
     * The response to the call, the same as the states give; none when it is left to them.
     *
     * @param  HookCall  $call
     * @return Option<HookResponse>
     */
    public function responseTo(HookCall $call): Option
    {
        $result = new WalkResult();

        foreach ($this->frames as $frame) {
            $rules = $frame->rulesFor($call);

            if (array_any($rules, self::needsStates(...))) {
                return new None();
            }

            if ($result->finishRules($rules, $call)) {
                break;
            }
        }

        return new Some($result->response());
    }

    /**
     * Whether the rule leaves the answer to the states.
     */
    private static function needsStates(ToolRuleData $rule): bool
    {
        return $rule->type->isOneOf(ToolRuleType::LeaveToStates, ToolRuleType::ShellLine);
    }
}
