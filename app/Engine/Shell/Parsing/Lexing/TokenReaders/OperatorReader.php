<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use Override;

/**
 * Reads a control operator, the longest one written at the cursor.
 */
final readonly class OperatorReader implements TokenReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $this->operatorAt($cursor)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();
        $operator = $this->operatorAt($cursor)->get();
        $length = strlen($operator->value);

        $cursor->advance($length);

        return OperatorToken::from(['operator' => $operator, 'sourceSpan' => $cursor->spanFrom($start)]);
    }

    /**
     * The operator written at the cursor, longest first.
     *
     * @param  LexingCursor  $cursor
     * @return Option<Operator>
     */
    private function operatorAt(LexingCursor $cursor): Option
    {
        foreach (Operator::cases() as $operator) {
            if ($cursor->startsWith($operator->value)) {
                return new Some($operator);
            }
        }

        return None::create();
    }
}
