<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockInstallation;
use Tests\TestCase;

/**
 * The updater's factory reset step (.docker/updater/factory-reset.sh) run for real against the mock Docker.
 */
#[OverTheWire]
final class FactoryResetScriptTest extends TestCase
{
    private const string REQUEST = 'storage/installation/reset/requested';

    private const string ACCOUNT = 'storage/installation/reset/account';

    private MockInstallation $installation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->installation->push(['README.md' => 'first']);
        $this->installation->update();
        $this->installation->docker->forgetCalls();
    }

    protected function tearDown(): void
    {
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_an_installation_without_a_reset_request_is_left_as_it_is(): void
    {
        $reset = $this->installation->factoryReset();

        $this->assertSame(0, $reset->getExitCode(), $reset->getErrorOutput());
        $this->assertSame([], $this->installation->docker->calls());
        $this->assertNotSame('', $this->installation->installedCommit());
    }

    public function test_a_requested_reset_removes_every_service_and_volume_but_the_updater_mirror(): void
    {
        $project = $this->installation->setting('COMPOSE_PROJECT_NAME');
        $mirror = "{$project}_updater-mirror";
        $this->installation->docker->holdVolumes("{$project}_postgres-data", "{$project}_agent-docker-data", $mirror);
        $this->installation->writeFile(self::REQUEST, 'sealed');

        $reset = $this->installation->factoryReset();

        $this->assertSame(0, $reset->getExitCode(), $reset->getErrorOutput());
        $removed = $this->installation->docker->callsHolding('rm --stop --force --volumes');
        $this->assertCount(1, $removed);
        $this->assertStringNotContainsString('updater', $removed[0]);
        $this->assertSame([$mirror], $this->installation->docker->volumes());
        $this->assertSame('', $this->installation->installedCommit());
        $this->assertFalse($this->installation->holdsFile(self::REQUEST));
        $this->assertTrue($this->installation->holdsFile(self::ACCOUNT));

        $this->installation->update();
        $this->assertTrue($this->installation->docker->wasRequested('artisan', 'installation:restore-reset-account'));
    }
}
