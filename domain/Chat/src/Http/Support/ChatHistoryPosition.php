<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Support\Str;

final readonly class ChatHistoryPosition
{
    private const string LATER = 'later:';

    private const string EARLIER = 'earlier:';

    private function __construct(public string $entryId, public bool $isLater) {}

    public static function read(string $token): self|null
    {
        if (str_starts_with($token, self::LATER)) {
            return self::of(substr($token, strlen(self::LATER)), true);
        }

        if (str_starts_with($token, self::EARLIER)) {
            return self::of(substr($token, strlen(self::EARLIER)), false);
        }

        return null;
    }

    private static function of(string $entryId, bool $isLater): self|null
    {
        return Str::isUlid($entryId) ? new self($entryId, $isLater) : null;
    }

    public static function earlier(string $entryId): string
    {
        return self::EARLIER.$entryId;
    }

    public static function later(string $entryId): string
    {
        return self::LATER.$entryId;
    }
}
