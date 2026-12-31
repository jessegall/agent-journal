<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Mcp\Attributes\RequiresSkill;

/**
 * Finds the tools of the journal that require a skill.
 */
final readonly class ToolSkillReader
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * The names of the tools that require a skill, by the key the skill is shipped under.
     *
     * @return array<string, list<string>>
     */
    public function toolsByKey(): array
    {
        $toolsByKey = [];

        foreach ($this->tools->namesWith(RequiresSkill::class) as $name) {
            foreach ($this->tools->classNamed($name)->flatMap(RequiresSkill::keyOf(...)) as $key) {
                $toolsByKey[$key][] = $name;
            }
        }

        return $toolsByKey;
    }
}
