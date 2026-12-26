<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events\Concerns;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Override;

/**
 * An event about who read a message, which joins the changes of its chat only when the chat shows it, and those of the
 * unread messages only when the reader sees their number.
 *
 * @phpstan-require-implements ChoosesItsGroups
 */
trait ChangesReading
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return match ($group) {
            MessageEvent::class => $this->isShown,
            MessageCountEvent::class => $this->isCounted,
            default => true,
        };
    }
}
