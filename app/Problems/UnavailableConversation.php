<?php

declare(strict_types=1);

namespace App\Problems;

use App\Problems\Contracts\ProblemConversation;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemHandoffConversation;
use App\Support\ActorReference;

/**
 * The conversation while the conversation domain is not installed: every call refuses before an agent or a message is made.
 */
final readonly class UnavailableConversation implements ProblemConversation
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function assertAvailable(): void
    {
        throw ProblemRefused::withoutConversation();
    }

    public function pairWith(ActorReference $recipient): ProblemHandoffConversation
    {
        throw ProblemRefused::withoutConversation();
    }

    public function authorizedUrl(string $inboxId): string
    {
        throw ProblemRefused::withoutConversation();
    }
}
