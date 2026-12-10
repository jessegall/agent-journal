<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ComposeRestartPolicyValidator;
use Tests\Architecture\TestCase;

/**
 * Every service of the journal comes back by itself after a crash or a reboot, unless someone stopped it on purpose:
 * each one says restart: unless-stopped, in compose.yaml or, for a development service, in compose.override.yaml.
 */
final class ComposeRestartPolicyTest extends TestCase
{
    public function test_every_service_restarts_unless_it_was_stopped(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(ComposeRestartPolicyValidator::class));
    }

    public function test_a_service_without_the_policy_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/missing-restart.yaml');
        $services = ArchitectureTester::findings(ComposeRestartPolicyValidator::class, [$fixture]);
        $without = array_filter($services, fn (string $service) => str_ends_with($service, "\t0"));

        $this->assertSame(['queue', 'vite'], array_values(array_map($this->nameOf(...), $without)));
    }

    private function nameOf(string $service): string
    {
        return explode("\t", $service)[1];
    }
}
