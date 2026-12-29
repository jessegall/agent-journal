<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events\Concerns;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;
use Override;

/**
 * An event that a message came or changed. What someone who looks at pages wrote has the pages of the chat read it again;
 * what anyone else wrote is sent to them whole.
 *
 * @phpstan-require-implements ChoosesItsGroups
 */
trait ReachesViewersWhole
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return match ($group) {
            MessageLineEvent::class, MessageListEvent::class => $this->isByViewer,
            default => true,
        };
    }
}
