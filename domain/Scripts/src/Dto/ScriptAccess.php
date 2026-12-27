<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The saved text the writer of a script started from, so a change never undoes that of somebody else.
 */
final class ScriptAccess extends JournalDto
{
    /**
     * @param  Option<string>  $seenSource  the saved text the writer started from; none for a change nobody typed
     */
    public function __construct(
        public readonly Option $seenSource,
    ) {}

    /**
     * Whether the writer started from a text other than the one saved now.
     */
    public function isOlderThan(string $saved): bool
    {
        return $this->seenSource->filter(static fn (string $seen): bool => $seen !== $saved)->isDefined();
    }
}
