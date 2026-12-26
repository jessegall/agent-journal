<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Contracts\ToolIndex;
use Domain\Skills\Models\Skill;

/**
 * Finds the skill a tool of the journal requires.
 */
final readonly class ToolSkillReader
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * The id of the skill the requested tool requires; none for a tool that requires none, or whose skill is not there.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    public function skillFor(HookCall $call): Option
    {
        return $call->toolName
            ->filter(JournalTool::isNamed(...))
            ->flatMap(fn (string $name): Option => $this->tools->classNamed(JournalTool::nameOf($name)))
            ->flatMap(RequiresSkill::keyOf(...))
            ->flatMap(static fn (string $key): Option => Skill::query()->shippedAs($key)->option())
            ->map(static fn (Skill $skill): string => $skill->id);
    }
}
