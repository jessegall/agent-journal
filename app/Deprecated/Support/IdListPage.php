<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Support\Exceptions\InvalidAssignmentPage;
use Illuminate\Support\Str;

/**
 * Which page of an id-ordered list to read, such as the record ids an actor holds or the actors work may go to: those
 * after an id, or from the start, at most 100 at a time.
 *
 * @deprecated
 */
final readonly class IdListPage
{
    public const int LARGEST_LIMIT = 100;

    /**
     * @throws InvalidAssignmentPage
     */
    public function __construct(
        public string|null $afterId = null,
        public int $limit = 20,
    ) {
        if ($this->hasInvalidLimit($limit)) {
            throw InvalidAssignmentPage::forLimit($limit);
        }

        if ($this->hasInvalidCursor($afterId)) {
            throw InvalidAssignmentPage::forCursor($afterId);
        }
    }

    private function hasInvalidLimit(int $limit): bool
    {
        return $limit < 1 || $limit > self::LARGEST_LIMIT;
    }

    /** @phpstan-assert-if-true !=null $afterId */
    private function hasInvalidCursor(string|null $afterId = null): bool
    {
        return $afterId !== null && ! Str::isUlid($afterId);
    }
}
