<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Secrets;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Masks known secrets in text that arrives in pieces: it hands out only what no secret can still be completing, keeps
 * the rest back for the next piece, and never splits a UTF-8 character.
 *
 * @deprecated
 */
final class SecretStreamMask
{
    /**
     * What a masked secret is shown as.
     */
    public const string MASKED = '[masked]';

    /**
     * The longest secret the mask matches across pieces; a longer one is no secret it can promise to catch.
     */
    public const int SECRET_BYTE_LIMIT = 4096;

    /**
     * The masked text not yet handed out, as a secret may still be completing in it.
     */
    private string $held = '';

    /**
     * @param  list<string>  $secrets
     */
    private function __construct(
        private readonly array $secrets,
        private readonly int $lookbehind,
    ) {}

    /**
     * The mask of these secrets, or none when one is longer than the mask can match across pieces.
     *
     * @param  list<string>  $secrets
     * @return Option<self>
     */
    public static function of(array $secrets): Option
    {
        $nonEmpty = array_filter($secrets, self::isSecret(...));
        $known = array_values($nonEmpty);
        $lengths = array_map(strlen(...), $known);
        $longest = max([0, ...$lengths]);

        if ($longest > self::SECRET_BYTE_LIMIT) {
            return None::create();
        }

        return Some::create(new self($known, max(0, $longest - 1)));
    }

    /**
     * Takes the next piece and hands out the masked text that no secret can still be completing.
     */
    public function feed(string $piece): string
    {
        $masked = $this->masked($this->held.$piece);
        $safeLength = self::characterBoundary($masked, strlen($masked) - $this->lookbehind);
        $this->held = substr($masked, $safeLength);

        return substr($masked, 0, $safeLength);
    }

    /**
     * Hands out what is held, as the stream ended cleanly.
     */
    public function finish(): string
    {
        $rest = $this->masked($this->held);
        $this->held = '';

        return $rest;
    }

    /**
     * Drops what is held unseen, as the stream broke off.
     */
    public function discard(): void
    {
        $this->held = '';
    }

    private function masked(string $text): string
    {
        return str_replace($this->secrets, self::MASKED, $text);
    }

    private static function isSecret(string $secret): bool
    {
        return $secret !== '';
    }

    /**
     * The length, at most the one given, that ends on a whole UTF-8 character.
     */
    private static function characterBoundary(string $text, int $length): int
    {
        $boundary = max(0, $length);

        while ($boundary > 0 && $boundary < strlen($text) && self::isContinuationByte($text[$boundary])) {
            $boundary--;
        }

        return $boundary;
    }

    private static function isContinuationByte(string $byte): bool
    {
        return (ord($byte) & 0xC0) === 0x80;
    }
}
