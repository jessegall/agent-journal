<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a double quoted range, "..." or $"...", where parameters, substitutions and a few escapes still count.
 */
final readonly class DoubleQuoteReader implements ArgumentValueReader
{
    /**
     * The characters a backslash escapes inside double quotes.
     */
    private const string ESCAPABLE = "\$`\"\\\n";

    public function __construct(
        private ArithmeticExpansionReader $arithmetic,
        private CommandSubstitutionReader $commandSubstitutions,
        private BacktickReader $backticks,
        private ParameterReader $parameters,
        private EscapeReader $escapes,
        private LiteralReader $literals,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '"' || $cursor->startsWith('$"');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();
        $opening = $cursor->peek() === '$' ? 2 : 1;

        $cursor->advance($opening);

        $values = $this->readInside($cursor, new Some('"'));

        if ($cursor->isAtEnd()) {
            $cursor->refuse(
                $start,
                __('core.engine.shell.parsing.lexing.argument_value_readers.double_quote.read.refuse'),
            );
        }

        $cursor->advance();

        return $cursor->valueFrom($start, ArgumentValueType::DoubleQuoted, $values);
    }

    /**
     * Reads the values of double quoted text up to the closing character, or to the end when there is none, as in the
     * body of an unquoted here document.
     *
     * @param  LexingCursor  $cursor
     * @param  Option<string>  $closing
     * @return list<ArgumentValue>
     */
    public function readInside(LexingCursor $cursor, Option $closing = new None()): array
    {
        $values = [];

        while (! $cursor->isAtEnd() && ! $this->isAtClosing($cursor, $closing)) {
            $values[] = $this->readValue($cursor, $closing);
        }

        return $values;
    }

    /**
     * Whether the cursor stands on the closing character, when there is one.
     *
     * @param  LexingCursor  $cursor
     * @param  Option<string>  $closing
     * @return bool
     */
    private function isAtClosing(LexingCursor $cursor, Option $closing = new None()): bool
    {
        return $closing->filter(static fn (string $character): bool => $cursor->peek() === $character)->isDefined();
    }

    /**
     * Reads one value of double quoted text.
     *
     * @param  LexingCursor  $cursor
     * @param  Option<string>  $closing
     * @return ArgumentValue
     */
    private function readValue(LexingCursor $cursor, Option $closing = new None()): ArgumentValue
    {
        foreach ($this->expandingReaders() as $reader) {
            if ($reader->reads($cursor)) {
                return $reader->read($cursor);
            }
        }

        if ($this->isAtEscape($cursor)) {
            return $this->escapes->read($cursor);
        }

        $stops = implode(['\\$`', ...$closing]);

        return $this->literals->readUntil($cursor, $stops);
    }

    /**
     * The readers of the values that still expand inside double quotes, in the order they are tried.
     *
     * @return list<ArgumentValueReader>
     */
    private function expandingReaders(): array
    {
        return [
            $this->arithmetic,
            $this->commandSubstitutions,
            $this->backticks,
            $this->parameters,
        ];
    }

    /**
     * Whether a backslash at the cursor escapes the character after it.
     */
    private function isAtEscape(LexingCursor $cursor): bool
    {
        $escaped = $cursor->peek(1);

        return $cursor->peek() === '\\' && Option::fromText($escaped)->isDefined() && str_contains(self::ESCAPABLE, $escaped);
    }
}
