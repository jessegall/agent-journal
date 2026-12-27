<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Mcp\Attributes\RequiresSkill;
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

    /**
     * The names of the tools that require a skill, by the id of the skill; without those whose skill is not there.
     *
     * @return array<string, list<string>>
     */
    public function toolsBySkill(): array
    {
        $toolsByKey = [];

        foreach ($this->tools->namesWith(RequiresSkill::class) as $name) {
            foreach ($this->tools->classNamed($name)->flatMap(RequiresSkill::keyOf(...)) as $key) {
                $toolsByKey[$key][] = $name;
            }
        }

        $toolsBySkill = [];

        $keys = Skill::query()->shippedUnder(array_keys($toolsByKey))->pluck('shipped_key', 'id');

        foreach ($keys as $skillId => $key) {
            $toolsBySkill[$skillId] = $toolsByKey[$key];
        }

        return $toolsBySkill;
    }
}
