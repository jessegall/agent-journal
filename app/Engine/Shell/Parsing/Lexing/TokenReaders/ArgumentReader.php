<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\ArgumentValueReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\ArithmeticExpansionReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\BacktickReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\CommandSubstitutionReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\DoubleQuoteReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\EscapeReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\LiteralReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\ParameterReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\ProcessSubstitutionReader;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\SingleQuoteReader;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use Override;

/**
 * Reads one argument, value after value, up to a blank, a newline or an operator.
 */
final readonly class ArgumentReader implements TokenReader
{
    public function __construct(
        private EscapeReader $escapes,
        private SingleQuoteReader $singleQuotes,
        private DoubleQuoteReader $doubleQuotes,
        private ArithmeticExpansionReader $arithmetic,
        private CommandSubstitutionReader $commandSubstitutions,
        private BacktickReader $backticks,
        private ParameterReader $parameters,
        private ProcessSubstitutionReader $processSubstitutions,
        private LiteralReader $literals,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return ! $cursor->isAtBoundary() || $cursor->startsProcessSubstitution();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();
        $values = [];

        while ($this->reads($cursor)) {
            $values[] = $this->readValue($cursor);
        }

        return ArgumentToken::from(['argument' => Argument::from([
            'span' => $cursor->spanFrom($start),
            'values' => $values,
        ])]);
    }

    /**
     * Reads the value at the cursor with the first reader that reads it.
     */
    private function readValue(LexingCursor $cursor): ArgumentValue
    {
        foreach ($this->valueReaders() as $reader) {
            if ($reader->reads($cursor)) {
                return $reader->read($cursor);
            }
        }

        return $this->literals->read($cursor);
    }

    /**
     * The readers of argument values, in the order they are tried; the literal reader reads whatever is left.
     *
     * @return list<ArgumentValueReader>
     */
    private function valueReaders(): array
    {
        return [
            $this->escapes,
            $this->singleQuotes,
            $this->doubleQuotes,
            $this->arithmetic,
            $this->commandSubstitutions,
            $this->backticks,
            $this->parameters,
            $this->processSubstitutions,
            $this->literals,
        ];
    }
}
