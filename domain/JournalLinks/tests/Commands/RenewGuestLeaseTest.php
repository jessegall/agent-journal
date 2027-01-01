<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\RenewGuestLease\RenewGuestLeaseCommand;
use Domain\JournalLinks\Dto\StandingAddress;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewGuestLeaseCommand::class)]
final class RenewGuestLeaseTest extends EngineTestCase
{
    public function test_the_journal_has_one_lease_that_takes_the_newest_address(): void
    {
        $this->dispatch(new RenewGuestLeaseCommand(new StandingAddress('one.example', false), 'build', 60));
        $this->dispatch(new RenewGuestLeaseCommand(new StandingAddress('two.example', true), 'build', 60));

        $leases = DB::table('journal_guest_lease')->get(['host', 'door']);

        $this->assertSame([['host' => 'two.example', 'door' => 'tunnel']], $leases->map(static fn (object $lease): array
            => (array) $lease)->all());
    }
}
