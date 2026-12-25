<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\ContainerResult;

/**
 * What came of a tool of a plugin that ran at once: what it printed, or its errors when it failed.
 */
final class ToolOutcome extends JournalDto
{
    /**
     * The most characters of what a tool printed that are read.
     */
    private const int TEXT_LIMIT = 20_000;

    public function __construct(public readonly string $text, public readonly bool $hasFailed = false) {}

    /**
     * What the container of the tool gave.
     */
    public static function ofResult(ContainerResult $result): self
    {
        if ($result->hasExitedWith(0)) {
            return new self(self::shortened($result->output));
        }

        if ($result->exitCode->isEmpty()) {
            return self::failed(__('plugins.mcp.declared_tool.out_of_time'));
        }

        return self::failed(self::shortened($result->errors->getOrElse($result->output)));
    }

    /**
     * A tool that failed for the reason.
     */
    public static function failed(string $reason): self
    {
        return new self($reason, hasFailed: true);
    }

    /**
     * The start of a text that is too long.
     */
    private static function shortened(string $text): string
    {
        return mb_strimwidth($text, 0, self::TEXT_LIMIT, '…');
    }
}
