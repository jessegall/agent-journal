<?php

declare(strict_types=1);

namespace Domain\Autofill\Events;

/**
 * A draft was updated: its chat, or its agent's answer.
 */
final readonly class DraftUpdated implements DraftEvent
{
    public function __construct(public string $draftId) {}
}
