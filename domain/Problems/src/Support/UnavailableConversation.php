<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Inboxes\Contracts\HelpConversation;
use Domain\Problems\Exceptions\ProblemRefused;

/**
 * The conversation while the conversation domain is not installed: every call refuses before an agent or a message is made.
 */
final readonly class UnavailableConversation implements HelpConversation
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function assertAvailable(): void
    {
        throw ProblemRefused::withoutConversation();
    }

    public function authorizedUrl(string $inboxId): string
    {
        throw ProblemRefused::withoutConversation();
    }
}
