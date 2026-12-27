<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Enums;

use Domain\JournalLinks\Enums\JournalLinkStatus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalLinkStatus::class)]
final class JournalLinkStatusTest extends EngineTestCase
{
    public function test_a_link_takes_only_the_steps_of_its_drawing(): void
    {
        $steps = [];

        foreach (JournalLinkStatus::cases() as $from) {
            foreach (JournalLinkStatus::cases() as $to) {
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
