<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\Models\SharedLinkLease;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PauseSharedLinkLeaseCommand::class)]
final class PauseSharedLinkLeaseTest extends EngineTestCase
{
    public function test_a_pause_of_a_lease_never_given_leaves_none(): void
    {
        $this->dispatch(new PauseSharedLinkLeaseCommand());

        $this->assertSame(0, SharedLinkLease::currentRevision());
        $this->assertDatabaseCount('shared_link_lease', 0);
    }
}
