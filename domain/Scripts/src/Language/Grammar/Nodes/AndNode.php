<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptRun;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Override;

/**
 * Conditions joined with AND: true when each holds.
 */
final class AndNode extends ConditionGroupNode
{
    /**
     * The word.
     */
    public const string WORD = ScriptGrammarWord::And->value;

    #[Override]
    public function word(): string
    {
        return self::WORD;
    }

    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return array_all($this->conditions, static fn (ConditionNode $node): bool => $node->holds($run));
    }

    #[Override]
    public function testedActorScope(): Option
    {
        foreach ($this->conditions as $condition) {
            $scope = $condition->testedActorScope();

            if ($scope->isDefined()) {
                return $scope;
            }
        }

        return None::create();
    }
}
