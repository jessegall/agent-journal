<?php

declare(strict_types=1);

namespace App\Processes;

/**
 * The bounded output an agent's shell is answered with: control bytes escaped first, then its last lines, then cut to
 * the byte budget at a whole character, so the reply never runs past its bound or splits a character.
 */
final readonly class AgentRunReplyService
{
    /**
     * The most lines of output a reply shows.
     */
    public const int LINE_LIMIT = 20;

    /**
     * The most bytes a whole reply takes, its own words included.
     */
    public const int BYTE_LIMIT = 4096;

    /**
     * The bytes kept back for the reply's own words around the output.
     */
    public const int ENVELOPE_BYTE_LIMIT = 512;

    /**
     * The newest lines of the output, escaped and cut to fit the reply.
     */
    public function preview(string $output): string
    {
        $escaped = addcslashes(mb_scrub($output, 'UTF-8'), "\0..\10\13..\37\177");
        $lines = explode("\n", rtrim($escaped, "\n"));
        $newest = implode("\n", array_slice($lines, -self::LINE_LIMIT));
        $budget = self::BYTE_LIMIT - self::ENVELOPE_BYTE_LIMIT;

        if (strlen($newest) <= $budget) {
            return $newest;
        }

        return mb_strcut($newest, strlen($newest) - $budget, null, 'UTF-8');
    }
}
