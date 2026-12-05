<?php

declare(strict_types=1);

namespace App\Skills;

use App\Processes\Dtos\ShellCommand;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;

/**
 * Whether a shell line read one handed skill's SKILL.md whole: the line names the file under the skills folder and
 * what it printed holds the file's first and last lines, so a driver without a skill tool still proves a read.
 */
final readonly class SkillFileReads
{
    /**
     * A skill file under the skills folder, its key in the first group.
     */
    private const string SKILL_FILE = '#/([a-z0-9][a-z0-9-]*)/SKILL\.md$#';

    public function __construct(private Files $files) {}

    /**
     * The key of the skill the line printed whole from the session's handed skills under this folder, or null.
     */
    public function readSkill(ShellCommand $command, string $printed, string $sessionId, string $skillsFolder): string|null
    {
        $skillKey = $this->namedSkill($command, $skillsFolder);

        if ($skillKey === null) {
            return null;
        }

        $file = FilePath::in(RootFolder::SessionSkills, "{$sessionId}/{$skillKey}/SKILL.md");

        if (! $this->files->exists($file)) {
            return null;
        }

        $isWhole = $this->hasPrintedWholeSkill($file, $printed);

        if ($isWhole) {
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

    private function hasText(string $line): bool
    {
        return trim($line) !== '';
    }

    private function hasPrintedWholeSkill(FilePath $file, string $printed): bool
    {
        $contents = $this->files->read($file);
        $printedLines = explode("\n", $contents);
        $nonEmpty = array_filter($printedLines, $this->hasText(...));
        $lines = array_values($nonEmpty);

        return $lines !== [] && str_contains($printed, $lines[0]) && str_contains($printed, end($lines));
    }
}
