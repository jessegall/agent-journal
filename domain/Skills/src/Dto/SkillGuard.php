<?php

declare(strict_types=1);

namespace Domain\Skills\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\States\Data\ToolRuleData;

/**
 * The tool rules that hold an agent back until it read one skill.
 */
final class SkillGuard extends JournalDto
{
    /**
     * @param  string  $skillId
     * @param  list<ToolRuleData>  $rules  each refusing until the skill is read
     */
    public function __construct(public readonly string $skillId, public readonly array $rules) {}
}
