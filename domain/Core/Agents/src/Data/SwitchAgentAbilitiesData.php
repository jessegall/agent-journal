<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Optional;

/**
 * What a user lets an agent do: start agents, answer the questions of those it started, and hear of errors of the
 * journal.
 */
final class SwitchAgentAbilitiesData extends CommandData
{
    /**
     * @param  bool|Optional  $startsAgents
     * @param  bool|Optional  $answersChildQuestions
     * @param  bool|Optional  $hearsJournalErrors
     */
    public function __construct(
        public readonly bool|Optional $startsAgents = new Optional(),
        public readonly bool|Optional $answersChildQuestions = new Optional(),
        public readonly bool|Optional $hearsJournalErrors = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        bool|Optional $startsAgents = new Optional(),
        bool|Optional $answersChildQuestions = new Optional(),
        bool|Optional $hearsJournalErrors = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
