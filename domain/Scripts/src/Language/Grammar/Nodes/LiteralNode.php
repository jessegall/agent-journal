<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * An operand that is the value itself: a text, a number, true, false or null.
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
    public function valueIn(ScriptEvaluation $evaluation): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(ScriptValidator $validator): void {}
}
