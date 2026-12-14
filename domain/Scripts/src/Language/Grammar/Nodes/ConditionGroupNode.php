<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptValidation;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Conditions joined together, with AND or OR.
 */
abstract class ConditionGroupNode extends ConditionNode
{
    /**
     * @param  non-empty-list<ConditionNode>  $conditions
     */
    final public function __construct(
        #[DataCollectionOf(ConditionNode::class)]
        public readonly array $conditions,
    ) {}

    /**
     * The group of these conditions; one alone stands as itself.
     *
     * @param  non-empty-list<ConditionNode>  $conditions
     * @return ConditionNode
     */
    final public static function of(array $conditions): ConditionNode
    {
        if (self::isSingle($conditions)) {
            return $conditions[0];
        }

        return new static($conditions);
    }

    /**
     * Whether one condition stands alone.
     *
     * @param  non-empty-list<ConditionNode>  $conditions
     * @return bool
     */
    private static function isSingle(array $conditions): bool
    {
        return count($conditions) === 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function uses(): array
    {
        $uses = array_map(static fn (ConditionNode $condition): array => $condition->uses(), $this->conditions);

        return array_merge(...$uses);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function validateWith(ScriptValidation $validation): void
    {
        foreach ($this->conditions as $condition) {
            $condition->validateWith($validation);
        }
    }
}
