<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\Option;
use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Override;

/**
 * An operand that is the value itself: a text, a number, true or false.
 */
final class LiteralNode extends OperandNode
{
    /**
     * The word.
     */
    public const string WORD = 'literal';

    public function __construct(public readonly mixed $value, public readonly SourcePositionData $position) {}

    /**
     * The value a token writes.
     */
    #[DecodesAnyJson]
    public static function of(ScriptToken $token, SourcePositionData $position): self
    {
        return new self(json_decode($token->text, true), $position);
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
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return ScriptType::ofValue($this->value);
    }
}
