<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\JournalRaisedAssertions;

final class RaisedTest
{
    public function test_raised(): void
    {
        $this->assertRaised(Made::class);
        $this->assertRaised(Made::class, static fn (Made $event): bool => $event->id === 1);
        $this->assertRaisedTimes(Made::class, 2);
        $this->assertNotRaised(Gone::class);
        $other->assertRaised(Made::class);
    }
}
