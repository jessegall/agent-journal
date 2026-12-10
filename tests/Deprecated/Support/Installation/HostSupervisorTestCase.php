<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Installation;

use Tests\Deprecated\TestCase;
use Tests\Deprecated\Support\Installation\MockInstallation;
use Tests\Deprecated\Support\Installation\MockHostSupervisor;

abstract class HostSupervisorTestCase extends TestCase
{
    protected const string APP = '1111111111111111111111111111111111111111111111111111111111111111';

    protected const string CREDENTIALS = '2222222222222222222222222222222222222222222222222222222222222222';

    protected const string REFUSED = '3333333333333333333333333333333333333333333333333333333333333333';

    protected const string DISPOSABLE = '4444444444444444444444444444444444444444444444444444444444444444';

    protected MockInstallation $installation;

    protected MockHostSupervisor $host;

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

    protected function container(string $service, string $id, string $specification, string $status): void
    {
        $this->host->admitServiceContainer($service, $id);
        $this->host->setMockFile('service-'.$service.'-id', $id);
        $this->host->setMockFile('container-'.$id.'-spec', $specification);
        $this->host->setMockFile('container-'.$id.'-status', $status);
    }

    protected function runPass(): void
    {
        $runner = $this->host->start();
        $runner->stop();
    }
}
