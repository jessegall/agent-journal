<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\TokenReaders;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;
use Override;

/**
 * Reads a redirect operator with the descriptor number written right before it, such as 2> or &>>.
 */
final readonly class RedirectReader implements TokenReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return ! $cursor->startsProcessSubstitution() && $this->redirectAt($cursor)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): Token
    {
        $start = $cursor->position();
        $descriptor = $this->descriptorAt($cursor);
        $digits = strspn($cursor->rest(), '0123456789');

        $cursor->advance($digits);

        $type = $this->typeAt($cursor)->get();
        $length = strlen($type->value);

        $cursor->advance($length);

        return RedirectToken::from([
            'type' => $type,
            'descriptor' => $descriptor,
            'sourceSpan' => $cursor->spanFrom($start),
            'hereDocument' => null,
        ]);
    }

    /**
     * The redirect written at the cursor, its descriptor digits skipped, or none.
     *
     * @param  LexingCursor  $cursor
     * @return Option<RedirectType>
     */
    private function redirectAt(LexingCursor $cursor): Option
    {
        $digits = strspn($cursor->rest(), '0123456789');
        $operator = substr($cursor->rest(), $digits, 3);

        return $this->typeStarting($operator);
    }

    /**
     * The redirect written at the cursor, with no descriptor before it.
     *
     * @param  LexingCursor  $cursor
     * @return Option<RedirectType>
     */
    private function typeAt(LexingCursor $cursor): Option
    {
        $operator = substr($cursor->rest(), 0, 3);

        return $this->typeStarting($operator);
    }

    /**
     * The longest redirect operator the text starts with.
     *
     * @param  string  $text
     * @return Option<RedirectType>
     */
    private function typeStarting(string $text): Option
    {
        foreach (RedirectType::cases() as $type) {
            if (str_starts_with($text, $type->value)) {
                return new Some($type);
            }
        }

        return None::create();
    }

    /**
     * The descriptor number written at the cursor, or none.
     *
     * @param  LexingCursor  $cursor
     * @return Option<int>
     */
    private function descriptorAt(LexingCursor $cursor): Option
    {
        $digits = strspn($cursor->rest(), '0123456789');

        if ($digits === 0) {
            return None::create();
        }

        $number = substr($cursor->rest(), 0, $digits);

        return new Some((int) $number);
    }
}
