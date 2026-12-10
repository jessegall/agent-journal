<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\CursorText;

/**
 * The opaque cursor of a notification page: the scope it was issued for and the sequence the next page reads below,
 * so a cursor taken to another scope is refused.
 *
 * @deprecated
 */
final readonly class NotificationCursor
{
    private function __construct(
        public string $scopeId,
        public int $beforeSequence,
    ) {}

    public static function at(string $scopeId, int $beforeSequence): self
    {
        return new self($scopeId, $beforeSequence);
    }

    /**
     * @throws NotificationCursorInvalid
     */
    public static function read(string $text, string $scopeId): self
    {
        $pieces = CursorText::piecesOf($text);

        if (self::hasInvalidReceiptCursor($pieces, $scopeId)) {
            throw NotificationCursorInvalid::create();
        }

        return new self($scopeId, (int) $pieces[1]);
    }

    public function text(): string
    {
        return CursorText::of([$this->scopeId, $this->beforeSequence]);
    }

    /** @param  array<array-key, mixed>  $pieces */
    private static function hasInvalidReceiptCursor(array $pieces, string $scopeId): bool
    {
        return count($pieces) !== 2 || $pieces[0] !== $scopeId || ! ctype_digit($pieces[1]);
    }
}
