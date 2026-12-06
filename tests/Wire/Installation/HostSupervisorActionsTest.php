<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockHostSupervisor;
use Tests\Support\Installation\MockInstallation;
use Tests\TestCase;

#[OverTheWire]
final class HostSupervisorActionsTest extends TestCase
{
    private const string APP = '1111111111111111111111111111111111111111111111111111111111111111';

    private const string CREDENTIALS = '2222222222222222222222222222222222222222222222222222222222222222';

    private const string REJECTED = '3333333333333333333333333333333333333333333333333333333333333333';

    private const string DISPOSABLE = '4444444444444444444444444444444444444444444444444444444444444444';

    private MockInstallation $installation;

    private MockHostSupervisor $host;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->host = $this->installation->supervisor();
    }

    protected function tearDown(): void
    {
        $this->host->remove();
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_it_starts_the_enrolled_app_by_id_and_leaves_credentials_stopped(): void
    {
        $this->host->admitRuntime(['app' => 'app-spec', 'credentials' => 'credentials-spec']);
        $this->container('app', self::APP, 'app-spec', 'exited');
        $this->container('credentials', self::CREDENTIALS, 'credentials-spec', 'exited');
        $this->runPass();

        $this->assertSame('reconciled', $this->host->reading('status'));
        $this->assertTrue($this->installation->docker->wasRequested('start', self::APP));
        $this->assertFalse($this->installation->docker->wasRequested('start', self::CREDENTIALS));
        $this->assertSame("credential-service\nexited", $this->host->reading('fault-credentials'));
    }

    public function test_it_fences_an_altered_spec_before_mutating_the_engine(): void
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
        $this->container('unowned', self::REJECTED, 'foreign-spec', 'exited');
        $this->host->candidate(self::DISPOSABLE, 'discardable-spec');
        $this->host->candidate(self::REJECTED, 'discardable-spec');
        $this->host->candidate(self::APP, 'app-spec');
        $this->runPass();

        $this->assertTrue($this->installation->docker->wasRequested('rm', self::DISPOSABLE));
        $this->assertFalse($this->installation->docker->wasRequested('rm', self::REJECTED));
        $this->assertFalse($this->installation->docker->wasRequested('rm', self::APP));
    }

    private function container(string $service, string $id, string $spec, string $status): void
    {
        $this->host->setMockFile('service-'.$service.'-id', $id);
        $this->host->setMockFile('container-'.$id.'-spec', $spec);
        $this->host->setMockFile('container-'.$id.'-status', $status);
    }

    private function runPass(): void
    {
        $runner = $this->host->start();
        $runner->stop();
    }
}
