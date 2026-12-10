<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\HostSupervisorTestCase;

#[OverTheWire]
final class HostSupervisorActionsTest extends HostSupervisorTestCase
{
    public function test_it_blocks_an_altered_specification_before_mutating_the_engine(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'altered-spec', 'exited');
        $this->runPass();

        $this->assertSame('spec-mismatch', $this->host->reading('status'));
        $this->assertSame('denied', $this->host->reading('session-admission'));
        $this->assertFalse($this->installation->docker->wasRequested('start', self::APP));
    }

    public function test_it_collects_only_stopped_candidates_whose_identity_matches_the_receipt(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec']);
        $this->container('app', self::APP, 'app-spec', 'healthy');
        $this->container('candidate', self::DISPOSABLE, 'discardable-spec', 'exited');
        $this->container('unowned', self::REFUSED, 'foreign-spec', 'exited');
        $this->host->candidate(self::DISPOSABLE, 'discardable-spec');
        $this->host->candidate(self::REFUSED, 'discardable-spec');
        $this->host->candidate(self::APP, 'app-spec');
        $this->runPass();

        $this->assertTrue($this->installation->docker->wasRequested(' rm ', self::DISPOSABLE));
        $this->assertFalse($this->installation->docker->wasRequested(' rm ', self::REFUSED));
        $this->assertFalse($this->installation->docker->wasRequested(' rm ', self::APP));
    }
}
