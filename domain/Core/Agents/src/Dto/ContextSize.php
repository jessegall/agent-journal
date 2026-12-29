<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * After how many tokens the context of an agent is compacted, and the number that was asked for.
 */
final class ContextSize extends JournalDto
{
    /**
     * @param  int  $tokens  what its model takes; 0 leaves it to the driver
     * @param  int  $asked  the size chosen or reported, which the model may be too small for
     */
    public function __construct(public readonly int $tokens, public readonly int $asked) {}

    /**
     * Whether the model takes less than was asked for.
     */
    public function isCapped(): bool
    {
        return $this->tokens < $this->asked;
    }
}
