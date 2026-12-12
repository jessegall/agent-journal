<?php

declare(strict_types=1);

namespace Domain\Autofill\Events;

/**
 * A draft was created and waits for its agent.
 */
final readonly class DraftCreated implements DraftEvent
{
    public function __construct(public string $draftId) {}
}
