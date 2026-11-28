<?php

declare(strict_types=1);

namespace Tests\Unit\Problems;

use App\Problems\Exceptions\ProblemRefused;
use App\Problems\UnavailableConversation;
use App\Support\ActorReference;
use Tests\TestCase;

/**
 * Without Chat, Core's conversation refuses every call, so Ask for help is not offered and a handoff refuses before
 * an agent or a message is made.
 */
final class UnavailableConversationTest extends TestCase
{
    public function test_every_call_refuses(): void
    {
        $conversation = new UnavailableConversation();

        $this->assertFalse($conversation->isAvailable());

        $this->assertThrows(fn () => $conversation->assertAvailable(), ProblemRefused::class);
        $this->assertThrows(
            fn () => $conversation->pairWith(ActorReference::forAgent('01JAGENT000000000000000001')),
            ProblemRefused::class,
        );
        $this->assertThrows(fn () => $conversation->authorizedUrl('01JINBOX000000000000000001'), ProblemRefused::class);
    }
}
