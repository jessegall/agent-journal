<?php

declare(strict_types=1);

namespace App\Problems;

use App\Problems\Contracts\ProblemConversation;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemChat;
use App\Support\ActorReference;

/**
 * The conversation while Chat is not installed: every call refuses before an agent or a message is made.
 */
final readonly class UnavailableConversation implements ProblemConversation
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function assertAvailable(): void
    {
        throw ProblemRefused::withoutChat();
    }

    public function pairWith(ActorReference $recipient): ProblemChat
    {
        throw ProblemRefused::withoutChat();
    }

    public function authorizedUrl(string $inboxId): string
    {
        throw ProblemRefused::withoutChat();
    }
}
