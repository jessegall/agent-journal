<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads a control operator, the longest one written at the cursor.
 */
final readonly class OperatorReader implements TokenReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $this->operatorAt($cursor)->isDefined();
    }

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
