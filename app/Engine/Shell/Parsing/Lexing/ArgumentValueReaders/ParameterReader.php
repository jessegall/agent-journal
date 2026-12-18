<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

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
        $startsParameter = $cursor->isAtOneOf('{'.self::NAME_START.self::SPECIAL, 1);

        return $cursor->isAt('$') && $startsParameter;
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
        if ($cursor->isAt('{')) {
            $cursor->skipBracketed(
                '{',
                '}',
                $start,
                __('core.engine.shell.parsing.lexing.argument_value_readers.parameter.skip_parameter.skip_bracketed'),
            );

            return;
        }

        if ($cursor->isAtOneOf(self::NAME_START)) {
            $length = strspn($cursor->rest(), self::NAME);

            $cursor->advance($length);

            return;
        }

        $cursor->advance();
    }
}
