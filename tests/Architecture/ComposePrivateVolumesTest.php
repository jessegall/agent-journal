<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * A private volume is mounted only by the services that own it: the sealed credentials of connected services reach the
 * app, which exchanges and borrows them, and no worker, host or agent container.
 */
final class ComposePrivateVolumesTest extends TestCase
{
    /**
     * Each private volume with the services that may mount it.
     */
    private const array OWNERS = [
        'integration-secrets' => ['app'],
    ];

    public function test_each_private_volume_is_mounted_only_by_its_owners(): void
    {
        $this->assertNoFindings($this->foreignMountsIn(base_path('compose.yaml')));
    }

    public function test_a_private_volume_mounted_by_another_service_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/foreign-secret-mount.yaml');

        $this->assertSame(['queue mounts integration-secrets'], $this->foreignMountsIn($fixture));
    }

    /**
     * @return list<string>
     */
    private function foreignMountsIn(string $composeFile): array
    {
        /** @var array{services: array<string, array{volumes?: list<string>}>} $compose */
        $compose = Yaml::parse(File::get($composeFile));
        $faults = [];

        foreach ($compose['services'] as $name => $service) {
            foreach ($service['volumes'] ?? [] as $mount) {
                $volume = explode(':', $mount)[0];
                $owners = self::OWNERS[$volume] ?? null;

                if ($owners !== null && ! in_array($name, $owners, true)) {
                    $faults[] = "{$name} mounts {$volume}";
                }
            }
        }

        return $faults;
    }
}
