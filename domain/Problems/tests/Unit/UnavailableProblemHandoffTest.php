<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Unit;

use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Support\UnavailableProblemHandoff;
use Domain\Problems\Tests\TestCase;

/**
 * Without Chat, Core's conversation refuses every call, so Ask for help is not offered and a handoff refuses before
 * an agent or a message is made.
 */
final class UnavailableProblemHandoffTest extends TestCase
{
    public function test_every_call_refuses(): void
    {
        $conversation = new UnavailableProblemHandoff();

        $this->assertFalse($conversation->isAvailable());

        $this->assertThrows(fn () => $conversation->assertAvailable(), ProblemRefused::class);
        $this->assertThrows(fn () => $conversation->authorizedUrl('01JINBOX000000000000000001'), ProblemRefused::class);
    }
}
