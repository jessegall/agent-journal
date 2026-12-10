<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Contracts\ProgramClassifier as ProgramClassifierContract;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Dtos\SegmentClassification;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\UnresolvedType;

/**
 * Classifies a journal command line: the journal is never run from a shell, so every journal line is unresolved and
 * its agent is told to use the journal's MCP tools.
 *
 * @deprecated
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
    ): SegmentClassification {
        $reason = AgentText::of('core.shell.no_journal_route');
        $unresolved = new UnresolvedFact(UnresolvedType::UnknownSubcommand, $node, $reason);

        return new SegmentClassification($node, [], [$unresolved], ShellType::Unknown, $program);
    }
}
