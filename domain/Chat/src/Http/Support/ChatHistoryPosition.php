<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Support\Str;

/**
 * @deprecated
 */
final readonly class ChatHistoryPosition
{
    private const string LATER = 'later:';

    private const string OLDER = 'older:';

    private function __construct(public string $entryId, public bool $isLater) {}

    public static function read(string $token): self|null
    {
        if (self::isLaterCursor($token)) {
            $entryId = Str::after($token, self::LATER);

            return self::of($entryId, true);
        }

        if (self::isOlderCursor($token)) {
            $entryId = Str::after($token, self::OLDER);

            return self::of($entryId, false);
        }

        return null;
    }

    private static function of(string $entryId, bool $isLater): self|null
    {
        if (! Str::isUlid($entryId)) {
            return null;
        }

        return new self($entryId, $isLater);
    }

    public static function older(string $entryId): string
    {
        return self::OLDER.$entryId;
    }

    public static function later(string $entryId): string
    {
        return self::LATER.$entryId;
    }

    private static function isLaterCursor(string $token): bool
    {
        return str_starts_with($token, self::LATER);
    }

    private static function isOlderCursor(string $token): bool
    {
        return str_starts_with($token, self::OLDER);
    }
}
