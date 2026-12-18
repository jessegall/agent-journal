<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a parameter: $name, a positional or special parameter such as $1 or $?, or ${...}.
 */
final readonly class ParameterReader implements ArgumentValueReader
{
    /**
     * The name start.
     */
    private const string NAME_START = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ_';

    /**
     * The name.
     */
    private const string NAME = self::NAME_START.'0123456789';

    /**
     * The special.
     */
    private const string SPECIAL = '0123456789@*#?$!-';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        $next = $cursor->peek(1);
        $startsParameter = Option::fromText($next)->isDefined() && str_contains('{'.self::NAME_START.self::SPECIAL, $next);

        return $cursor->peek() === '$' && $startsParameter;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();

        $cursor->advance();

        $this->skipParameter($cursor, $start);

        return $cursor->valueFrom($start, ArgumentValueType::Parameter);
    }

    /**
     * Moves the cursor past the parameter after its $.
     */
    private function skipParameter(LexingCursor $cursor, int $start): void
    {
        if ($cursor->peek() === '{') {
            $cursor->skipBracketed(
                '{',
                '}',
                $start,
                __('core.engine.shell.parsing.lexing.argument_value_readers.parameter.skip_parameter.skip_bracketed'),
            );

            return;
        }

        if (str_contains(self::NAME_START, $cursor->peek())) {
            $length = strspn($cursor->rest(), self::NAME);

            $cursor->advance($length);

            return;
        }

        $cursor->advance();
    }
}
