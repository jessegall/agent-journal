<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * Every service of the journal comes back by itself after a crash or a reboot, unless someone stopped it on purpose:
 * each one says restart: unless-stopped, in compose.yaml or, for a development service, in compose.override.yaml.
 */
final class ComposeRestartPolicyTest extends TestCase
{
    private const string RESTART_POLICY = 'unless-stopped';

    public function test_every_service_restarts_unless_it_was_stopped(): void
    {
        $installed = $this->services(base_path('compose.yaml'));
        $development = $this->services(base_path('compose.override.yaml'));
        $developmentOnly = array_diff_key($development, $installed);

        $faults = [
            ...$this->servicesWithoutThePolicy($installed),
            ...$this->servicesWithoutThePolicy($developmentOnly),
        ];

        $this->assertNoResults($faults);
    }

    public function test_a_service_without_the_policy_is_caught(): void
    {
        $fixture = $this->services(base_path('tests/Fixtures/Architecture/Compose/missing-restart.yaml'));

        $this->assertSame(['queue', 'vite'], $this->servicesWithoutThePolicy($fixture));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function services(string $composeFile): array
    {
        /** @var array{services: array<string, array<string, mixed>>} $compose */
        $compose = Yaml::parse(File::get($composeFile), Yaml::PARSE_CUSTOM_TAGS);

        return $compose['services'];
    }

    /**
     * @param  array<string, array<string, mixed>>  $services
     * @return list<string>
     */
    private function servicesWithoutThePolicy(array $services): array
    {
        $faults = [];

        foreach ($services as $name => $service) {
            if (($service['restart'] ?? null) !== self::RESTART_POLICY) {
                $faults[] = $name;
            }
        }

        return $faults;
    }
}
