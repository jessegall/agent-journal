<?php

declare(strict_types=1);

namespace App\Support\Rules;

use App\Agents\Data\AgentText;
use App\Processes\Contracts\ProgramClassifier as ProgramClassifierContract;
use App\Processes\Data\ExecutionContext;
use App\Processes\Data\ProgramIdentity;
use App\Processes\Data\Word;
use App\Shell\Data\PartClassification;
use App\Shell\Data\UnresolvedFact;
use App\Shell\Enums\CommandType;
use App\Shell\Enums\UnresolvedType;

/**
 * Classifies a journal command line: the journal is never run from a shell, so every journal line is unresolved and
 * its agent is told to use the journal's MCP tools.
 */
final readonly class ProgramClassifier implements ProgramClassifierContract
{
    public function classifies(ProgramIdentity $program): bool
    {
        return $program->family === 'journal';
    }

    /**
     * @param  list<Word>  $words
     */
    public function classify(
        array $words,
        int $node,
        ProgramIdentity $program,
        ExecutionContext $context,
    ): PartClassification {
        $reason = AgentText::of('core.shell.no_journal_route');
        $unresolved = new UnresolvedFact(UnresolvedType::UnknownSubcommand, $node, $reason);

        return new PartClassification($node, [], [$unresolved], CommandType::Unknown, $program);
    }
}
