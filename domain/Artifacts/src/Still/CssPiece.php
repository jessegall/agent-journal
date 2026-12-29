<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * One piece of CSS: a token, or a function or block with the pieces inside it.
 */
final class CssPiece
{
    private const string EMPTY_TEXT = '';

    /**
     * @var list<CssPiece>
     */
    public array $inside = [];

    /**
     * @param  CssType  $type
     * @param  string  $value  the words of the piece with its escapes read
     * @param  string  $unit  what follows the digits of a number
     * @param  bool  $isId  whether a hash is also a name on its own
     */
    public function __construct(
        public CssType $type,
        public string $value = self::EMPTY_TEXT,
        public readonly string $unit = self::EMPTY_TEXT,
        public readonly bool $isId = false,
    ) {}

    /**
     * Makes the piece an address that stays, without quotes.
     */
    public function becomeUrl(string $address): void
    {
        $this->type = CssType::Url;
        $this->value = $address;
        $this->inside = [];
    }

    /**
     * @return bool
     */
    public function isSpace(): bool
    {
        return $this->type === CssType::Whitespace || $this->type === CssType::Comment;
    }

    /**
     * Whether the piece is neither space nor a comment.
     */
    public function isWord(): bool
    {
        $isBetweenWords = $this->isSpace();

        return ! $isBetweenWords;
    }

    /**
     * @param  string  $delim
     * @return bool
     */
    public function isDelim(string $delim): bool
    {
        return $this->type === CssType::Delim && $this->value === $delim;
    }
}
