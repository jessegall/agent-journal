<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptPredicate;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * One operand and a question about it, such as hook.closingWords IS EMPTY.
 */
final class PredicateNode extends ConditionNode
{
    public function __construct(
        public readonly OperandNode $operand,
        #[Hidden, MapInputName('type')]
        public readonly string $predicateWords,
    ) {}

    /**
     * The question about the operand.
     */
    public static function of(OperandNode $operand, ScriptPredicate $predicate): self
    {
        return new self($operand, implode(' ', $predicate::words()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return $this->predicateWords;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function uses(): array
    {
        return [
            $this->predicateWords,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return $this->predicate()->holds($this->operand->valueIn($run));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->operand->validateWith($validation);

        foreach ($this->operand->typeIn($validation) as $type) {
            $this->validateType($validation, $type);
        }
    }

    /**
     * Adds a problem when the question cannot be asked of a value of the type.
     */
    private function validateType(ScriptValidation $validation, ScriptType $type): void
    {
        $types = $this->predicate()->types();
        $isTaken = $types === [] || in_array($type, $types, true);

        if (! $isTaken) {
            $validation->refuse($this->operand->position->line, __('scripts.language.grammar.nodes.comparison.type', [
                'words' => implode(' ', $this->predicate()::words()),
                'type' => $type->label(),
            ]));
        }
    }

    /**
     * The registered question of the node's words.
     */
    private function predicate(): ScriptPredicate
    {
        return self::registry()->conditionOf($this->predicateWords, ScriptPredicate::class)->get();
    }
}
