<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\UnresolvedType;

/**
 * Turns the executable word of a command into its canonical program: the literal text
 * loses every directory component, then a declared spelling maps to its family. Operands are never touched, and a word
 * whose text is only known at run time is unresolved, never an empty name.
 *
 * @deprecated
 */
final readonly class ProgramNameNormalizer
{
    /**
     * @param  list<ProgramSpelling>  $spellings
     */
    public function canonical(Word $word, int $node, array $spellings): ProgramIdentity|UnresolvedFact
    {
        $original = $word->literal();

        if ($this->hasNoProgramName($original)) {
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

    /** @phpstan-assert-if-false !=null $original */
    private function hasNoProgramName(string|null $original = null): bool
    {
        return $original === null || $original === '';
    }
}
