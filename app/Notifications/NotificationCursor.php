<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Exceptions\NotificationCursorInvalid;

/**
 * The opaque cursor of a notification page: the scope it was issued for and the sequence the next page reads below,
 * so a cursor taken to another scope is refused.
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

        if (count($pieces) !== 2 || $pieces[0] !== $scopeId || ! ctype_digit($pieces[1])) {
            throw NotificationCursorInvalid::create();
        }

        return new self($scopeId, (int) $pieces[1]);
    }

    public function text(): string
    {
        return CursorText::of([$this->scopeId, $this->beforeSequence]);
    }
}
