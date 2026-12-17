<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Override;

/**
 * NOT before a condition.
 */
final class NotNode extends ConditionNode
{
    /**
     * The word.
     */
    public const string WORD = ScriptGrammarWord::Not->value;

    public function __construct(public readonly ConditionNode $condition) {}

    /**
     * NOT before the condition.
     */
    public static function of(ConditionNode $condition): self
    {
        return new self($condition);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return self::WORD;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function uses(): array
    {
        return $this->condition->uses();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return ! $this->condition->holds($run);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->condition->validateWith($validation);
    }
}
