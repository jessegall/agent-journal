<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Override;

/**
 * An operand that reads a field, such as hook.prompt.
 */
final class FieldNode extends OperandNode
{
    /**
     * The word.
     */
    public const string WORD = 'field';

    /**
     * @param  non-empty-list<string>  $path
     * @param  SourcePositionData  $position
     */
    public function __construct(public readonly array $path, public readonly SourcePositionData $position) {}

    /**
     * The operand that reads the field at the path.
     *
     * @param  non-empty-list<string>  $path
     * @param  SourcePositionData  $position
     * @return self
     */
    public static function of(array $path, SourcePositionData $position): self
    {
        return new self($path, $position);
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
        return $run->valueAt($this->path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return $validation->valueType($this->path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemTypeIn(ScriptValidation $validation): Option
    {
        return $validation->itemType($this->path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $validation->field($this->path, $this->position->line);
    }
}
