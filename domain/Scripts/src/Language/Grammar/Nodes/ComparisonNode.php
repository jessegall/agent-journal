<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptComparison;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * Two operands compared by a comparison, such as hook.prompt STARTS WITH "deploy".
 */
final class ComparisonNode extends ConditionNode
{
    public function __construct(
        public readonly OperandNode $left,
        #[Hidden, MapInputName('type')]
        public readonly string $comparisonWords,
        public readonly OperandNode $right,
    ) {}

    /**
     * The two operands compared by the comparison.
     */
    public static function of(OperandNode $left, ScriptComparison $comparison, OperandNode $right): self
    {
        return new self($left, implode(' ', $comparison::words()), $right);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return $this->comparisonWords;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function uses(): array
    {
        return [
            $this->comparisonWords,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return $this->comparison()->holds($this->left->valueIn($run), $this->right->valueIn($run));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->left->validateWith($validation);
        $this->right->validateWith($validation);

        foreach ($this->left->typeIn($validation) as $type) {
            $this->validateType($validation, $type, $this->comparison()->operands()->takesLeft($type));
        }

        foreach ($this->right->typeIn($validation) as $type) {
            $this->validateType($validation, $type, $this->comparison()->operands()->takesRight($type));
        }
    }

    /**
     * Adds a problem when the comparison does not take a value of the type.
     */
    private function validateType(ScriptValidation $validation, ScriptType $type, bool $isTaken): void
    {
        if (! $isTaken) {
            $validation->refuse($this->left->position->line, __('scripts.language.grammar.nodes.comparison.type', [
                'words' => implode(' ', $this->comparison()::words()),
                'type' => $type->label(),
            ]));
        }
    }

    /**
     * The registered comparison of the node's words.
     */
    private function comparison(): ScriptComparison
    {
        return self::registry()->conditionOf($this->comparisonWords, ScriptComparison::class)->get();
    }
}
