<?php

declare(strict_types=1);

namespace App\Shell;

use App\Agents\Data\AgentText;
use App\Processes\Data\Word;
use App\Processes\Dtos\ProgramIdentity;
use App\Shell\Data\ProgramSpellings;
use App\Shell\Dtos\UnresolvedFact;
use App\Shell\Enums\UnresolvedType;

/**
 * Turns the executable word of a command into its canonical program: the literal text
 * loses every directory component, then a declared spelling maps to its family. Operands are never touched, and a word
 * whose text is only known at run time is unresolved, never an empty name.
 */
final readonly class ProgramNames
{
    /**
     * @param  list<ProgramSpellings>  $spellings
     */
    public function canonical(Word $word, int $node, array $spellings): ProgramIdentity|UnresolvedFact
    {
        $original = $word->literal();

        if ($original === null || $original === '') {
            return new UnresolvedFact(
                UnresolvedType::UnresolvedExecutable,
                $node,
                AgentText::of('core.shell.program_dynamic'),
            );
        }

        $name = basename($original);

        foreach ($spellings as $family) {
            if ($family->names($name)) {
                return new ProgramIdentity($family->family, $original);
            }
        }

        return new ProgramIdentity($name, $original);
    }

    /**
     * The families an undeclared name looks like a spelling of, to suggest in a proposal.
     *
     * @param  list<ProgramSpellings>  $spellings
     * @return list<string>
     */
    public function proposalHints(ProgramIdentity $program, array $spellings): array
    {
        $matchingFamilies = array_filter(
            $spellings,
            fn (ProgramSpellings $family) => $family->resembles($program->family),
        );

        $names = array_map(fn (ProgramSpellings $family) => $family->family, $matchingFamilies);

        return array_values($names);
    }
}
