<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Models\AgentSession;
use App\Skills\Models\SkillGeneration;

/**
 * The files of the skills a session was handed, in the layout every driver reads: a folder per skill key holding its
 * SKILL.md from the generation the session holds. The same generation and keys always give the same files.
 */
final readonly class SessionSkillFileWriter
{
    /**
     * @param  array<string, string>  $files  bytes by path inside the session's skills folder
     */
    private function __construct(
        public array $files,
    ) {}

    public static function none(): self
    {
        return new self([]);
    }

    public static function of(AgentSession $session, SkillGeneration $generation): self
    {
        $files = [];

        foreach ($session->skill_keys as $key) {
            $entry = $generation->entry($key);

            if ($entry !== null) {
                $files["{$key}/SKILL.md"] = $entry->markdown;
            }
        }

        return new self($files);
    }
}
