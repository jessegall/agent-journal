<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Contracts\ScriptComparison;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Enums\ScriptType;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * Two operands compared by a comparison, such as hook.prompt STARTS WITH "deploy".
 */
final class ComparisonNode extends ConditionNode
{
    /**
     * The field that holds the scope that names the actor's type.
     */
    private const array ACTOR_TYPE = ['actor', 'type'];

    /**
     * The comparison that checks for one value.
     */
    private const string IS = 'IS';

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
        return new self($left, Condition::of($comparison)->phrase, $right);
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
        return [$this->comparisonWords];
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
                'words' => Condition::of($this->comparison())->phrase,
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function testedActorScope(): Option
    {
        if (! $this->isTypeTest()) {
            return None::create();
        }

        return $this->writtenName();
    }

    /**
     * Whether it asks what type of actor something is.
     */
    private function isTypeTest(): bool
    {
        return $this->isActorType() && $this->comparisonWords === self::IS;
    }

    /**
     * Whether its left side is the type of the actor.
     */
    private function isActorType(): bool
    {
        return $this->left instanceof FieldNode && $this->left->path === self::ACTOR_TYPE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlyTestedActorScope(): Option
    {
        return $this->testedActorScope();
    }

    /**
     * The name the right side writes: a text in quotes, or a full name such as Journal.Actors.Scope.Agent; none for any
     * other operand.
     *
     * @return Option<string>
     */
    private function writtenName(): Option
    {
        if ($this->isQuotedName()) {
            return new Some($this->right->value);
        }

        if ($this->isFullName()) {
            return new Some(implode('.', $this->right->path));
        }

        return None::create();
    }

    /**
     * Whether it is full name.
     *
     * @phpstan-assert-if-true FieldNode $this->right
     *
     * @return bool
     */
    private function isFullName(): bool
    {
        return $this->right instanceof FieldNode && $this->right->path[0] === 'Journal';
    }

    /**
     * Whether it is quoted name.
     *
     * @phpstan-assert-if-true LiteralNode $this->right
     *
     * @return bool
     */
    private function isQuotedName(): bool
    {
        return $this->right instanceof LiteralNode && is_string($this->right->value);
    }
}
