<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use PhpOption\Option;

/**
 * The saved text of a script a writer started from, so a save over a newer version is refused and nothing is lost.
 */
final readonly class SeenSource
{
    /**
     * @param  Option<string>  $text  the saved text; none for a change nobody typed, such as one by a tool
     */
    public function __construct(public Option $text) {}

    /**
     * Whether the writer started from a text other than the one saved now.
     */
    public function isOlderThan(string $saved): bool
    {
        return $this->text->filter(static fn (string $seen): bool => $seen !== $saved)->isDefined();
    }
}
