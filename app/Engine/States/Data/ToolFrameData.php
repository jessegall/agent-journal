<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\HookCall;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The rules of one frame of a stack, its state first and then its behaviours.
 */
final class ToolFrameData extends JournalData
{
    /**
     * @param  list<ToolRuleData>  $rules
     */
    public function __construct(
        #[DataCollectionOf(ToolRuleData::class)]
        public readonly array $rules,
    ) {}

    /**
     * The rules that are about the tool of the call.
     *
     * @param  HookCall  $call
     * @return list<ToolRuleData>
     */
    public function rulesFor(HookCall $call): array
    {
        return array_values(array_filter($this->rules, static fn (ToolRuleData $rule): bool => $rule->appliesTo($call)));
    }
}
