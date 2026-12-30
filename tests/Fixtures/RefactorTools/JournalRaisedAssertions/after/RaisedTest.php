<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\JournalRaisedAssertions;

final class RaisedTest
{
    public function test_raised(): void
    {
        $this->journal->assertRaised(Made::class);
        $this->journal->assertRaised(Made::class, static fn (Made $event): bool => $event->id === 1);
        $this->journal->assertRaised(Made::class, times: 2);
        $this->journal->assertRaised(Gone::class, times: 0);
        $other->assertRaised(Made::class);
    }
}
