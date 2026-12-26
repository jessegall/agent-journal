<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Shell\Lines\Dto\ShellLine;

/**
 * Finds the commands of a shell line that no rule covers, so the agent has to classify them.
 */
final readonly class UnknownCommandReader
{
    /**
     * The commands of the line without a rule, by their shape; the line's own functions are left out.
     *
     * @param  ShellLine  $line
     * @return array<string, string>
     */
    public function commandsIn(ShellLine $line): array
    {
        $unknown = [];

        foreach ($line->segments as $segment) {
            $isOwnFunction = $segment->programName()->filter($line->definesFunction(...))->isDefined();

            if ($isOwnFunction || ! $segment->does->isUnknownToRules()) {
                continue;
            }

            $text = $line->textOf($segment);

            $unknown[$segment->shape->getOrElse($text)] = $text;
        }

        return $unknown;
    }
}
