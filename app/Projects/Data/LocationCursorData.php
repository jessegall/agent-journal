<?php

declare(strict_types=1);

namespace App\Projects\Data;

use JsonException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * A page cursor of the start locations as the page carries it: the directory's cursor, bound to the search and the
 * viewer it was made for, under short keys so the address stays short.
 */
final class LocationCursorData extends Data
{
    public function __construct(
        #[MapName('s')]
        public readonly string $search,
        #[MapName('v')]
        public readonly string $viewer,
        #[MapName('c')]
        public readonly string $cursor,
        #[MapName('a')]
        public readonly bool $isAcrossProjects = false,
    ) {}

    public function encode(): string
    {
        return rtrim(strtr(base64_encode($this->toJson()), '+/', '-_'), '=');
    }

    public static function decode(string $wrapped): self|null
    {
        $decoded = base64_decode(strtr($wrapped, '-_', '+/'), true);

        if ($decoded === false) {
            return null;
        }

        try {
            return self::from(json_decode($decoded, true, 3, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError) {
            return null;
        }
    }

    /**
     * Whether the cursor was made for this search and viewer.
     */
    public function isBoundTo(string $search, string $viewer, bool $isAcrossProjects): bool
    {
        return $this->search === $search && $this->viewer === $viewer && $this->isAcrossProjects === $isAcrossProjects;
    }
}
