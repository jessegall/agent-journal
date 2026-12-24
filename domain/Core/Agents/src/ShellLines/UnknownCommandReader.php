<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Parsing\Dto\ShellLine;

/**
 * Finds the commands of a shell line that no rule covers, so the agent has to classify them.
 */
final readonly class UnknownCommandReader
{
    public function __construct(private CommandClassifier $classifier, private SegmentShape $shapes) {}

    /**
     * The commands of the line without a rule, by their shape; the line's own functions are left out.
     *
     * @param  ShellLine  $line
     * @return array<string, string>
     */
    public function commandsIn(ShellLine $line): array
    {
        $classification = $this->classifier->classify($line);
        $unknown = [];

        foreach ($line->segments as $index => $segment) {
            $isOwnFunction = $segment->programName()->filter($line->definesFunction(...))->isDefined();

            if ($isOwnFunction || ! self::isUnknownToRules($classification->segments[$index])) {
                continue;
            }

            $text = $line->textOf($segment);

            $unknown[$this->shapes->ofCommand($text)] = $text;
        }

        return $unknown;
    }

    /**
     * Whether no rule covers the command, so the agent has to classify it.
     */
    private static function isUnknownToRules(SegmentClassification $classified): bool
    {
        return ! $classified->isKnown() && array_all($classified->unresolved, self::isReasonUnknownToRules(...));
    }

    /**
     * Whether a reason only says the rules lack the command, subcommand or option.
     */
    private static function isReasonUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}
