<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What a chat mark is about when its dialog can show more of it than its line: a skill, whose text it shows.
 *
 * @deprecated
 */
enum MarkSubjectType: string
{
    case Skill = 'skill';
}
