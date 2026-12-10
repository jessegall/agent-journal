<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Shipped;

use App\Deprecated\Skills\Conditions\SkillConditionFactory;
use App\Deprecated\Skills\Contracts\MandatorySkill;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Dtos\SkillSectionList;

/**
 * Core's skill for starting processes the user watches, written in resources/skills/core/processes.md; every agent
 * reads it whole when its session first runs.
 *
 * @deprecated
 */
final class ProcessesSkill implements MandatorySkill
{
    public function key(): string
    {
        return 'journal-processes';
    }

    public function name(): string
    {
        return 'Processes';
    }

    public function description(): string
    {
        return 'Read before running a command the user may want to watch, such as a test, build or download.';
    }

    public function condition(): SkillCondition
    {
        return SkillConditionFactory::everyone();
    }

    public function sections(): SkillSectionList
    {
        return SkillSectionList::fromFile('core/processes.md');
    }
}
