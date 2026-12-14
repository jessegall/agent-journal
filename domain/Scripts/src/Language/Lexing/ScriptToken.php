<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use Override;

/**
 * One token of a script, with its text as it was written.
 */
final readonly class ScriptToken implements Token
{
    public function __construct(
        public ScriptTokenType $type,
        public string $text,
        private SourceSpan $span,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function span(): SourceSpan
    {
        return $this->span;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSyntax(): bool
    {
        return $this->type->isNot(ScriptTokenType::Comment);
    }

    /**
     * Whether the token is this keyword or symbol.
     */
    public function is(string $text): bool
    {
        return $this->type->isOneOf(ScriptTokenType::Name, ScriptTokenType::Symbol) && $this->text === $text;
    }

    /**
     * Whether the token writes a value: a text, a number, true, false or null.
     */
    public function isValue(): bool
    {
        return $this->type->isOneOf(ScriptTokenType::Text, ScriptTokenType::Word) && json_validate($this->text);
    }
}
