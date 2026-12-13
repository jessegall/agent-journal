<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;
use PhpOption\Option;

/**
 * An operand that is the value itself: a text, a number, true or false.
 */
final readonly class LiteralNode extends OperandNode
{
    private function __construct(public mixed $value, public SourcePosition $position) {}

    /**
     * The value a token writes.
     */
    #[DecodesAnyJson]
    public static function of(ScriptToken $token, SourcePosition $position): self
    {
        return new self(json_decode($token->text, true), $position);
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
    public function validate(ScriptValidation $validation): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return ScriptType::ofValue($this->value);
    }
}
