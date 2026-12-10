<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ComposeCredentialValidator;

/**
 * Only the credential service holds GitHub credentials: no other service of compose.yaml or
 * compose.override.yaml reads its settings file, is given the credentials key, or mounts the sealed credentials'
 * volume. The app containers may mount the service's socket, and nothing more of it.
 */
final class ComposeCredentialIsolationTest extends TestCase
{
    public function test_no_service_but_the_credential_service_holds_the_key_or_the_sealed_credentials(): void
    {
        $faults = ArchitectureTester::findingsOf(ComposeCredentialValidator::class);

        $this->assertNoResults($faults);
    }

    public function test_a_service_given_the_key_file_or_the_volume_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/credentials-leak.yaml');
        $findings = ArchitectureTester::findingsByFile(ComposeCredentialValidator::class, [$fixture]);
        $faults = array_merge([], ...array_values($findings));

        $this->assertSame(['queue', 'worker'], array_map($this->serviceOf(...), $faults));
    }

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
