<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Str;

/**
 * A version of a repository: a tag and the commit it stands for.
 */
final class RepositoryVersion extends JournalDto
{
    /**
     * A tag that numbers a release, such as v1.2.0.
     */
    private const string RELEASE_PATTERN = '~^v?\d+(\.\d+)*$~D';

    /**
     * A tag that numbers a version, a release or not.
     */
    private const string NUMBERED_PATTERN = '~^v?\d~D';

    public function __construct(
        public readonly string $name,
        public readonly string $commit,
    ) {}

    /**
     * Whether it is a release: a numbered version with nothing after its number, such as a dash and beta.
     */
    public function isRelease(): bool
    {
        return preg_match(self::RELEASE_PATTERN, $this->name) === 1;
    }

    /**
     * Where it stands before or after the other: the highest version first, and tags without a number last.
     */
    public function orderWith(self $other): int
    {
        $isNumbered = $this->isNumbered();

        if ($isNumbered !== $other->isNumbered()) {
            if ($isNumbered) {
                return -1;
            }

            return 1;
        }

        if (! $isNumbered) {
            return strcmp($this->name, $other->name);
        }

        return version_compare($other->number(), $this->number());
    }

    /**
     * Whether the tag begins with a number.
     */
    private function isNumbered(): bool
    {
        return preg_match(self::NUMBERED_PATTERN, $this->name) === 1;
    }

    /**
     * The tag without the v before its number.
     */
    private function number(): string
    {
        return Str::chopStart($this->name, 'v');
    }
}
