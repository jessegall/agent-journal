<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockHostEnrollment;
use Tests\Support\Installation\MockHostSupervisor;
use Tests\Support\Installation\MockInstallation;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 30, reason: 'The installer runs several subprocesses and syncs each durable checkpoint.')]
final class HostSupervisorEnrollmentTest extends TestCase
{
    private MockInstallation $installation;

    private MockHostSupervisor $host;

    private MockHostEnrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->host = $this->installation->supervisor();
        $this->enrollment = new MockHostEnrollment($this->host);
    }

    protected function tearDown(): void
    {
        $this->host->remove();
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_fresh_enrollment_reuses_infrastructure_after_an_interrupted_health_check(): void
    {
        $this->infrastructure();
        $this->host->setMockFile('queue-unhealthy');
        $first = $this->enrollment->enroll();
        $this->assertFalse($first->isSuccessful());
        $reservation = File::directories($this->enrollment->registry)[0];
        $instance = $this->enrollment->instance($reservation);
        $this->assertSame("adopting\n", File::get($instance.'/state/stage'));
        $this->assertFileDoesNotExist($this->enrollment->recovery($reservation).'/credentials.env');
        File::delete($this->installation->docker->folder.'/queue-unhealthy');

        $next = $this->enrollment->enroll();
        $this->assertTrue($next->isSuccessful(), $next->getErrorOutput());
        $this->assertSame($reservation, trim($next->getOutput()));
        $this->assertSame("ready\n", File::get($instance.'/state/stage'));
        $this->assertCount(2, $this->installation->docker->callsHolding('volume create'));
        $this->assertCount(1, $this->installation->docker->callsHolding('network create'));
        $key = $this->enrollment->recovery($reservation).'/credentials.env';
        $fingerprint = hash_file('sha256', $key);
        $this->assertSame(0600, fileperms($key) & 0777);

        $this->enrollment->endpoint('unix:///run/mock/rootless.sock');
        $repeated = $this->enrollment->enroll();
        $this->assertTrue($repeated->isSuccessful(), $repeated->getErrorOutput());
        $this->assertSame($reservation, trim($repeated->getOutput()));
        $this->assertSame($fingerprint, hash_file('sha256', $key));
        $this->assertCount(1, File::directories($this->enrollment->registry));

        $this->host->setMockFile('volume-orchard-credentials-identity', 'replacement');
        $replacement = $this->enrollment->enroll();
        $this->assertFalse($replacement->isSuccessful());
        $this->assertSame($fingerprint, hash_file('sha256', $key));
    }

    public function test_adoption_preserves_the_existing_key_and_stops_only_superseded_services(): void
    {
        $this->infrastructure(isExisting: true);
        $key = base64_encode(str_repeat('a', 32));
        $this->enrollment->existingInstallation($key);
        $updater = str_repeat('a', 64);
        $credentialService = str_repeat('b', 64);
        $session = str_repeat('c', 64);
        $this->projectContainer($updater, 'updater');
        $this->projectContainer($credentialService, 'credentials');
        $this->projectContainer($session, 'session');
        $this->host->setMockFile('project-containers', implode("\n", [$updater, $credentialService, $session]));
        $reference = 'k2-'.str_repeat('e', 26);
        $account = [1, 'user', 2, 'github', $reference, 'account'];
        $this->sealedCredential($reference, $key);
        $wrongOwner = [1, 'user', 3, 'github', $reference, 'account'];
        $this->host->setMockFile('integration-accounts', json_encode($wrongOwner, JSON_THROW_ON_ERROR));

        $interrupted = $this->enrollment->enroll();
        $this->assertFalse($interrupted->isSuccessful());
        $reservation = File::directories($this->enrollment->registry)[0];
        $instance = $this->enrollment->instance($reservation);
        $recovery = $this->enrollment->recovery($reservation);
        $this->assertSame("infrastructure\n", File::get($instance.'/state/enrollment-step'));
        $this->assertFileDoesNotExist($recovery.'/verified-credentials');
        $fingerprint = hash_file('sha256', $recovery.'/credentials.env');

        $manifest = json_encode($account, JSON_THROW_ON_ERROR);
        $this->host->setMockFile('integration-accounts', $manifest."\n");
        $run = $this->enrollment->enroll();

        $this->assertTrue($run->isSuccessful(), $run->getErrorOutput());
        $this->assertSame($reservation, trim($run->getOutput()));
        $original = $this->enrollment->installation.'/.credentials.env';
        $this->assertSame($fingerprint, hash_file('sha256', $original));
        $this->assertSame($fingerprint, hash_file('sha256', $recovery.'/credentials.env'));
        $proof = "1\n".hash('sha256', $manifest."\n")."\n";
        $this->assertSame($proof, File::get($recovery.'/verified-credentials'));
        $this->assertTrue($this->installation->docker->wasRequested('update --restart=no', $updater));
        $this->assertTrue($this->installation->docker->wasRequested('update --restart=no', $credentialService));
        $this->assertFalse($this->installation->docker->wasRequested('stop --time', $session));
        $this->assertFalse($this->installation->docker->wasRequested('volume create'));
        $this->assertStringNotContainsString($key, $run->getOutput().$run->getErrorOutput());
    }

    public function test_development_topology_cannot_keep_a_mount_that_reaches_the_host_engine(): void
    {
        $this->infrastructure(isExisting: true, hostMount: '/run');
        $this->enrollment->existingInstallation(base64_encode(str_repeat('a', 32)));
        $run = $this->enrollment->enroll();

        $this->assertFalse($run->isSuccessful());
        $reservation = File::directories($this->enrollment->registry)[0];
        $instance = $this->enrollment->instance($reservation);
        $this->assertSame("denied\n", File::get($instance.'/state/credentials-admission'));
        $this->assertFileDoesNotExist($this->enrollment->recovery($reservation).'/credentials.env');
    }

    private function infrastructure(bool $isExisting = false, string|null $hostMount = null): void
    {
        $ids = [
            'postgres' => str_repeat('1', 64),
            'redis' => str_repeat('2', 64),
            'agent-docker' => str_repeat('3', 64),
        ];

        foreach ($ids as $service => $id) {
            $name = $isExisting ? 'service-'.$service.'-id' : 'service-'.$service.'-new-id';
            $this->host->setMockFile($name, $id);
            $this->host->setMockFile('container-'.$id.'-spec', $service.'-specification');
            $this->host->setMockFile('container-'.$id.'-mounts', '[]');
            $mounts = $hostMount === null ? [] : [['Type' => 'bind', 'Source' => $hostMount]];
            $inspection = ['HostConfig' => ['Privileged' => false, 'NetworkMode' => 'bridge'], 'Mounts' => $mounts];
            $this->host->setMockFile('container-'.$id.'-inspection', json_encode($inspection, JSON_THROW_ON_ERROR));
        }

        if ($isExisting) {
            $this->host->setMockFile('volume-list', 'orchard-database');
        }

        $this->host->setMockFile('nested-engine-id', 'contained-engine');
    }

    private function sealedCredential(string $reference, string $key): void
    {
        $folder = $this->installation->docker->folder.'/credentials';
        File::makeDirectory($folder, 0700);
        $randomPrefix = str_repeat('n', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            'synthetic secret',
            $reference.'|user:2|github',
            $randomPrefix,
            (string) base64_decode($key, true),
        );
        File::put($folder.'/'.$reference, $randomPrefix.$sealed);
        $this->host->setMockFile('volume-list', "orchard-database\norchard-credentials");
        $this->host->setMockFile('reviewed-credential-image', 'sha256:'.str_repeat('d', 64));
    }

    private function projectContainer(string $id, string $service): void
    {
        $this->host->setMockFile('container-'.$id.'-service', $service);
        $this->host->setMockFile('container-'.$id.'-spec', $service.'-specification');
        $this->host->setMockFile('container-'.$id.'-status', 'running');
        $this->host->setMockFile('container-'.$id.'-restart', 'unless-stopped');
    }
}
