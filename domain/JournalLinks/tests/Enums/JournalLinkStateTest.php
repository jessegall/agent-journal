<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Enums;

use Domain\JournalLinks\Enums\JournalLinkState;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(JournalLinkState::class)]
final class JournalLinkStateTest extends EngineTestCase
{
    public function test_a_link_takes_only_the_steps_of_its_drawing(): void
    {
        $steps = [];

        foreach (JournalLinkState::cases() as $from) {
            foreach (JournalLinkState::cases() as $to) {
                if ($from->canBecome($to)) {
                    $steps[] = "{$from->value} to {$to->value}";
                }
            }
        }

        $this->assertSame([
            'joining to active',
            'active to away',
            'active to ended',
            'away to active',
            'away to ended',
        ], $steps);
    }
}
