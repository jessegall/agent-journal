<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * An operand that is a list of values in parentheses, such as ("open", "started").
 */
final class ListNode extends OperandNode
{
    /**
     * The word.
     */
    public const string WORD = 'list';

    /**
     * @param  list<OperandNode>  $values
     * @param  SourcePositionData  $position
     */
    public function __construct(
        #[DataCollectionOf(OperandNode::class)]
        public readonly array $values,
        public readonly SourcePositionData $position,
    ) {}

    /**
     * The operand that is the list of these values.
     *
     * @param  list<OperandNode>  $values
     * @param  SourcePositionData  $position
     * @return self
     */
    public static function of(array $values, SourcePositionData $position): self
    {
        return new self($values, $position);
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
    public function valueIn(ScriptRun $run): mixed
    {
        return array_map(static fn (OperandNode $value): mixed => $value->valueIn($run), $this->values);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return new Some(ScriptType::List);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        foreach ($this->values as $value) {
            $value->validateWith($validation);
        }
    }
}
