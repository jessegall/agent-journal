<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Engine\Data\JournalDto;
use PhpOption\Option;

/**
 * What a change of a script needs to know about its writer: the saved text the writer started from, and whether the
 * writer may change the script at all.
 */
final class ScriptAccess extends JournalDto
{
    /**
     * @param  Option<string>  $seenSource  the saved text the writer started from; none for a change nobody typed
     * @param  bool  $isEditAllowed  whether the writer may change the script; always for a script of everybody
     */
    public function __construct(
        public readonly Option $seenSource,
        public readonly bool $isEditAllowed,
    ) {}

    /**
     * Whether the writer started from a text other than the one saved now.
     */
    public function isOlderThan(string $saved): bool
    {
        return $this->seenSource->filter(static fn (string $seen): bool => $seen !== $saved)->isDefined();
    }
}
