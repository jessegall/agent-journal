<?php

declare(strict_types=1);

namespace App\Engine\Shell\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Enums\Join;
use App\Engine\Shell\Lines\Enums\ShellDialect;
use Attribute;
use Closure;
use Override;

/**
 * Refuses a command whose output goes anywhere but the process: a pipe, a redirect or tee. The whole output is the
 * process's, for the user to watch and the agent to read in parts.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class PlainCommand extends TextValidationAttribute
{
    /**
     * Fails a command that pipes, redirects or tees its output.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        if (self::sendsOutputAway($text)) {
            $fail(__('core.attributes.plain_command.validate'));
        }
    }

    /**
     * Whether the command sends its output into a pipe, a file or tee.
     */
    private static function sendsOutputAway(string $command): bool
    {
        $line = app(ShellLineReader::class)->read($command, ShellDialect::Sh);

        if ($line->compoundRedirects !== []) {
            return true;
        }

        foreach ($line->segments as $segment) {
            if (self::isPipedOrRedirected($segment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the segment pipes into the next, redirects, or is tee.
     */
    private static function isPipedOrRedirected(CommandSegment $segment): bool
    {
        return $segment->join->isOneOf(Join::Pipe, Join::PipeWithErrors)
            || $segment->redirects !== []
            || $segment->programName()->filter(static fn (string $name): bool => $name === 'tee')->isDefined();
    }
}
