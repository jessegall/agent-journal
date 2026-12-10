<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\CursorText;

/**
 * Where a catch-up of one scope's changes stands: the scope it was issued for, the last version examined and the
 * upper version the scan was pinned to, so pages of one scan never reach past it. A cursor taken to another scope is
 * refused.
 *
 * @deprecated
 */
final readonly class NotificationChangeCursor
{
    private function __construct(
        public string $scopeId,
        public int $afterVersion,
        public int $upperVersion,
    ) {}

    public static function at(string $scopeId, int $afterVersion, int $upperVersion): self
    {
        return new self($scopeId, $afterVersion, $upperVersion);
    }

    /**
     * @throws NotificationCursorInvalid
     */
    public static function read(string $text, string $scopeId): self
    {
        $pieces = CursorText::piecesOf($text);

        if (self::hasInvalidChangeCursor($pieces, $scopeId)) {
            throw NotificationCursorInvalid::create();
        }

        return new self($scopeId, (int) $pieces[1], (int) $pieces[2]);
    }

    /**
     * Whether a scan is under way, so its pinned upper version still holds.
     */
    public function isScanning(): bool
    {
        return $this->upperVersion > $this->afterVersion;
    }

    public function text(): string
    {
        return CursorText::of([$this->scopeId, $this->afterVersion, $this->upperVersion]);
    }

    /** @param  array<array-key, mixed>  $pieces */
    private static function hasInvalidChangeCursor(array $pieces, string $scopeId): bool
    {
        return count($pieces) !== 3 || $pieces[0] !== $scopeId || ! ctype_digit($pieces[1]) || ! ctype_digit($pieces[2]);
    }
}
