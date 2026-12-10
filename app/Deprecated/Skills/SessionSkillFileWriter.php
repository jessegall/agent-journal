<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Skills\Resources\SkillGenerationResource;

/**
 * The files of the skills a session was handed, in the layout every driver reads: a folder per skill key holding its
 * SKILL.md from the generation the session holds. The same generation and keys always give the same files.
 *
 * @deprecated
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

    public static function of(AgentSessionResource $session, SkillGenerationResource $generation): self
    {
        $files = [];

        foreach ($session->skillKeys as $key) {
            $entry = $generation->entry($key);

            if ($entry->isDefined()) {
                $files["{$key}/SKILL.md"] = $entry->get()->markdown;
            }
        }

        return new self($files);
    }
}
