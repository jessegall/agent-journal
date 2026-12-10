<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;

/**
 * Whether a shell line read one handed skill's SKILL.md whole: the line names the file under the skills folder and
 * its output contains the file's contents.
 *
 * @deprecated
 */
final readonly class SkillFileReadValidator
{
    /**
     * A skill file under the skills folder, its key in the first group.
     */
    private const string SKILL_FILE = '#/([a-z0-9][a-z0-9-]*)/SKILL\.md$#';

    public function __construct(private FileService $files) {}

    /**
     * The key of the skill the line printed whole from the session's handed skills under this folder, or null.
     */
    public function readSkill(
        ShellCommand $command,
        string $printed,
        string $sessionId,
        string $skillsFolder,
    ): string|null {
        $skillKey = $this->namedSkill($command, $skillsFolder);

        if ($skillKey === null) {
            return null;
        }

        $file = FilePath::in(RootFolder::SessionSkills, "{$sessionId}/{$skillKey}/SKILL.md");

        if ($this->hasPrintedExistingSkill($file, $printed)) {
            return $skillKey;
        }

        return null;
    }

    /**
     * The key of the skill file one of the line's arguments names under the skills folder.
     */
    private function namedSkill(ShellCommand $command, string $skillsFolder): string|null
    {
        foreach ($command->segments as $piece) {
            foreach ($piece->arguments as $argument) {
                $isSkillFile = str_starts_with($argument, "{$skillsFolder}/")
                    && preg_match(self::SKILL_FILE, $argument, $match) === 1;

                if ($isSkillFile) {
                    return $match[1];
                }
            }
        }

        return null;
    }

    private function hasPrintedWholeSkill(FilePath $file, string $printed): bool
    {
        $text = $this->files->read($file);
        $contents = rtrim($text, "\r\n");

        return $contents !== '' && str_contains($printed, $contents);
    }

    private function hasPrintedExistingSkill(FilePath $file, string $printed): bool
    {
        return $this->files->exists($file) && $this->hasPrintedWholeSkill($file, $printed);
    }
}
