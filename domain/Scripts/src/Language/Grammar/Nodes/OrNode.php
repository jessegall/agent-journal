<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Override;

/**
 * Conditions joined with OR: true when one holds.
 */
final class OrNode extends ConditionGroupNode
{
    /**
     * The word.
     */
    public const string WORD = ScriptGrammarWord::Or->value;

    #[Override]
    public function word(): string
    {
        return self::WORD;
    }

    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return array_any($this->conditions, static fn (ConditionNode $node): bool => $node->holds($run));
    }
}
