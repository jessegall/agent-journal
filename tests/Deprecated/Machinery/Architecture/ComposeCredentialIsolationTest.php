<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Architecture\TestCase;

/**
 * Only the credential service holds GitHub credentials: no other service of compose.yaml or
 * compose.override.yaml reads its settings file, is given the credentials key, or mounts the sealed credentials'
 * volume. The app containers may mount the service's socket, and nothing more of it.
 */
final class ComposeCredentialIsolationTest extends TestCase
{
    /** @param array<string, mixed> $inspection */
    #[DataProvider('liveInspections')]
    public function test_live_inspection_refuses_privileges_and_indirect_credential_access(
        array $inspection,
        int $expected,
    ): void {
        $inputs = [
            json_encode($inspection, JSON_THROW_ON_ERROR),
            '/run/owner/docker.sock',
            '/home/owner/.local/share/agent-journal-host',
            '/home/owner/.local/share/agent-journal-recovery',
            'orchard-credentials',
        ];
        $boundary = new Process([PHP_BINARY, base_path('scripts/supervisor/tools/compose-spec.php'), 'verify-boundary']);
        $boundary->setInput(implode("\0", $inputs)."\0");

        $this->assertSame($expected, $boundary->run());
    }

    /** @return iterable<string, array{array<string, mixed>, int}> */
    public static function liveInspections(): iterable
    {
        $host = ['Privileged' => false, 'NetworkMode' => 'bridge'];

        yield 'isolated container' => [['HostConfig' => $host, 'Mounts' => []], 0];
        yield 'mount of the rootless endpoint parent' => [[
            'HostConfig' => $host,
            'Mounts' => [['Type' => 'bind', 'Source' => '/run/owner']],
        ], 1];
        yield 'extra capability' => [[
            'HostConfig' => [...$host, 'CapAdd' => ['NET_ADMIN']],
            'Mounts' => [],
        ], 1];
        yield 'network namespace shared with another container' => [[
            'HostConfig' => [...$host, 'NetworkMode' => 'container:other'],
            'Mounts' => [],
        ], 1];
        yield 'sealed credential volume' => [[
            'HostConfig' => $host,
            'Mounts' => [['Type' => 'volume', 'Name' => 'orchard-credentials']],
        ], 1];
        yield 'dedicated key in another container' => [[
            'HostConfig' => $host,
            'Config' => ['Env' => ['INTEGRATION_CREDENTIALS_KEY=synthetic']],
            'Mounts' => [],
        ], 1];
    }

    private function serviceOf(string $fault): string
    {
        return explode("\t", $fault)[0];
    }
}
