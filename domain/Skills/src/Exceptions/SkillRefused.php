<?php

declare(strict_types=1);

namespace Domain\Skills\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a skill is refused.
 */
final class SkillRefused extends DomainRefusal
{
    /**
     * A skill whose name gives the folder name another skill has.
     */
    public static function folderTaken(string $name, string $other, string $folder): self
    {
        return new self('skill.folder_taken', __('skills.refused.folder_taken', [
            'name' => $name,
            'other' => $other,
            'folder' => $folder,
        ]));
    }
}
