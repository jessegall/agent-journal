<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Dtos\CommandPart;
use App\Processes\Dtos\ShellCommand;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;

/**
 * Whether a shell line read one handed skill's SKILL.md whole: a lone cat of the file, or a sed or head that reads from
 * its first line to at least its last, so a driver without a skill tool still proves a read.
 */
final readonly class SkillFileReads
{
    /**
     * A skill file under the skills folder, its key in the first group.
     */
    private const string SKILL_FILE = '#/([a-z0-9][a-z0-9-]*)/SKILL\.md$#';

    /**
     * A sed print from the first line, its last line in the first group.
     */
    private const string FIRST_LINES = '/^1,(\d+)p$/';

    public function __construct(private Files $files) {}

    /**
     * The key of the skill the line read whole from the session's handed skills under this folder, or null.
     */
    public function readSkill(ShellCommand $command, string $sessionId, string $skillsFolder): string|null
    {
        if (count($command->parts) !== 1) {
            return null;
        }

        $part = $command->parts[0];
        $path = $part->arguments[array_key_last($part->arguments) ?? 0] ?? '';

        if (! str_starts_with($path, "{$skillsFolder}/") || preg_match(self::SKILL_FILE, $path, $match) !== 1) {
            return null;
        }

        $file = FilePath::in(Place::SessionSkills, "{$sessionId}/{$match[1]}/SKILL.md");

        if (! $this->files->exists($file)) {
            return null;
        }

        $lineCount = substr_count(rtrim($this->files->read($file), "\n"), "\n") + 1;
        $lastLineRead = $this->lastLineRead($part);

        return $lastLineRead >= $lineCount ? $match[1] : null;
    }

    /**
     * How far the part reads the file from its first line: all of it for a lone cat, the range's end for sed -n 1,Np
     * and the count for head -n N; zero for anything else.
     */
    private function lastLineRead(CommandPart $part): int
    {
        $arguments = array_slice($part->arguments, 0, -1);

        return match (true) {
            $part->program === 'cat' && $arguments === [] => PHP_INT_MAX,
            $part->program === 'sed' && count($arguments) === 2 && $arguments[0] === '-n' => $this->rangeEnd($arguments[1]),
            $part->program === 'head' && count($arguments) === 2 && $arguments[0] === '-n' => (int) $arguments[1],
            default => 0,
        };
    }

    private function rangeEnd(string $range): int
    {
        return preg_match(self::FIRST_LINES, $range, $match) === 1 ? (int) $match[1] : 0;
    }
}
