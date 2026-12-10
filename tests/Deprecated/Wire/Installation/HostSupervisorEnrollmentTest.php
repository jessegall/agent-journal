<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockHostEnrollment;
use Tests\Deprecated\Support\Installation\MockHostSupervisor;
use Tests\Deprecated\Support\Installation\MockInstallation;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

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

    public function test_fresh_enrollment_reuses_infrastructure_after_an_interrupted_health_validation(): void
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
        $actual = File::get($this->installation->docker->folder.'/container-'.$updater.'-restart');
        $this->assertSame("no\n", $actual);
        $this->assertSame("no\n", File::get($this->installation->docker->folder.'/container-'.$credentialService.'-restart'));
        $this->assertSame('unless-stopped', File::get($this->installation->docker->folder.'/container-'.$session.'-restart'));
        $this->assertSame('running', File::get($this->installation->docker->folder.'/container-'.$session.'-status'));
        $this->assertFalse($this->installation->docker->wasRequested('volume create'));
        $this->assertStringNotContainsString($key, $run->getOutput().$run->getErrorOutput());
    }

    public function test_mixed_store_resumes_a_prepared_reference_switch_without_resealing_again(): void
    {
        $this->infrastructure(isExisting: true);
        $dedicatedKey = base64_encode(str_repeat('a', 32));
        $applicationBytes = str_repeat('b', 32);
        $this->enrollment->existingInstallation($dedicatedKey);
        $this->enrollment->reviewAccountsVolume('orchard-accounts', base64_encode($applicationBytes));
        $currentReference = 'k2-'.str_repeat('e', 26);
        $accountsReference = 'k1-'.str_repeat('f', 26);
        $this->sealedCredential($currentReference, $dedicatedKey);
        $dockerFolder = $this->installation->docker->folder;
        $accountFolder = $dockerFolder.'/account-credentials';
        File::makeDirectory($accountFolder, 0700);
        $accountKey = hash_hkdf('sha256', $applicationBytes, 32, 'journal integration credentials');
        File::put($accountFolder.'/'.$accountsReference, $this->sealForOwner($accountsReference, $accountKey, 3));
        $this->host->setMockFile('volume-list', "orchard-database\norchard-credentials\norchard-accounts\n");
        $original = [
            [1, 'user', 2, 'github', $currentReference, 'first'],
            [2, 'user', 3, 'github', $accountsReference, 'second'],
        ];
        $manifest = implode("\n", array_map(fn (array $account) => json_encode($account, JSON_THROW_ON_ERROR), $original));
        $this->host->setMockFile('integration-accounts', $manifest."\n");
        $this->host->setMockFile('reference-switch-unavailable');
        $interrupted = $this->enrollment->enroll();

        $this->assertFalse($interrupted->isSuccessful());
        $reservation = File::directories($this->enrollment->registry)[0];
        $instance = $this->enrollment->instance($reservation);
        $recovery = $this->enrollment->recovery($reservation);
        $this->assertSame("denied\n", File::get($instance.'/state/credentials-admission'));
        $this->assertFileExists($recovery.'/migration/prepared.sql');
        $this->assertSame($manifest."\n", File::get($dockerFolder.'/integration-accounts'));
        $fingerprint = hash_file('sha256', $recovery.'/migration/credentials.env');

        File::delete($dockerFolder.'/reference-switch-unavailable');
        $resumed = $this->enrollment->enroll();

        $this->assertTrue($resumed->isSuccessful(), $resumed->getErrorOutput());
        $this->assertSame($fingerprint, hash_file('sha256', $recovery.'/migration/credentials.env'));
        $this->assertSame("migrated\n", File::get($instance.'/state/credential-verification'));
        $this->assertSame("denied\n", File::get($instance.'/state/credentials-admission'));
        $this->assertSame(1, count($this->installation->docker->callsHolding('/supervisor/reseal-credentials.php')));
        $expected = File::get($accountFolder.'/'.$accountsReference);
        $actual = File::get($dockerFolder.'/credential-snapshot/'.$accountsReference);
        $this->assertSame(
            $expected,
            $actual,
        );
        $this->assertSame(
            File::get($dockerFolder.'/credentials/'.$currentReference),
            File::get($dockerFolder.'/credential-snapshot/'.$currentReference),
        );
        $verified = File::get($recovery.'/verified-credentials');
        $this->assertStringStartsWith("2\n", $verified);
        $this->assertStringNotContainsString($accountsReference, File::get($dockerFolder.'/integration-accounts'));
        $this->assertStringNotContainsString($currentReference, File::get($dockerFolder.'/integration-accounts'));
    }

    public function test_refused_registration_keeps_the_ready_enrollment_for_recovery(): void
    {
        $this->infrastructure();
        $this->enrollment->useSystemd();
        $this->host->setMockFile('systemd-disabled');
        $refused = $this->enrollment->install();

        $this->assertSame(78, $refused->getExitCode());
        $reservation = File::directories($this->enrollment->registry)[0];
        $instance = $this->enrollment->instance($reservation);
        $this->assertSame("ready\n", File::get($instance.'/state/stage'));
        $this->assertDirectoryDoesNotExist($reservation.'/writer');
        $this->assertFileDoesNotExist($instance.'/state/heartbeat');
        $key = $this->enrollment->recovery($reservation).'/credentials.env';
        $fingerprint = hash_file('sha256', $key);

        $resumed = $this->enrollment->enroll();

        $this->assertTrue($resumed->isSuccessful(), $resumed->getErrorOutput());
        $this->assertSame($reservation, trim($resumed->getOutput()));
        $this->assertSame($fingerprint, hash_file('sha256', $key));
        $this->assertCount(2, $this->installation->docker->callsHolding('volume create'));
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

    public function test_install_and_updates_keep_an_existing_checkout_and_active_session(): void
    {
        $this->infrastructure(isExisting: true);
        $this->enrollment->existingInstallation(base64_encode(str_repeat('a', 32)));
        $this->enrollment->useSystemd();
        $this->enrollment->reviewRuntime();
        $updater = str_repeat('a', 64);
        $session = str_repeat('c', 64);
        $this->projectContainer($updater, 'updater');
        $this->projectContainer($session, 'session');
        $this->host->setMockFile('project-containers', $updater."\n".$session);
        $this->host->setMockFile('release-tip', str_repeat('a', 40));
        $this->host->setMockFile('systemd-enrollment-registry', $this->enrollment->registry);

        try {
            $install = $this->enrollment->bootstrap('install.sh');
            $install->run();
            $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
            $updates = $this->enrollment->bootstrap('enable-updates.sh');
            $updates->run();
            $this->assertTrue($updates->isSuccessful(), $updates->getErrorOutput());
            $reservation = trim($install->getOutput());
            $this->assertSame($reservation, trim($updates->getOutput()));
            $this->assertFileExists($this->enrollment->installation.'/.installed-commit');
            $this->assertTrue($this->installation->docker->wasRequested('stop --time', $updater));
            $this->assertFalse($this->installation->docker->wasRequested('stop --time', $session));
            $this->assertFalse($this->installation->docker->wasRequested('access:owner-provision'));
            $this->assertFalse($this->installation->docker->wasRequested('volume create'));
            $instance = $this->enrollment->instance($reservation);
            $this->assertSame("denied\n", File::get($instance.'/state/credentials-admission'));
            $this->assertFileExists($instance.'/state/heartbeat');
        } finally {
            $this->stopMockSupervisor();
        }
    }

    public function test_install_provisions_a_fresh_owner_only_after_a_healthy_release(): void
    {
        $this->infrastructure();
        File::deleteDirectory($this->enrollment->installation);
        $this->enrollment->useSystemd();
        $this->enrollment->reviewRuntime();
        $statusFolder = $this->host->home.'/installation-status';
        File::makeDirectory($statusFolder, 0700);
        $this->enrollment->publishStatusIn($statusFolder);
        $this->enrollment->runtimeServices(['postgres', 'redis', 'agent-docker', 'app', 'web']);
        $commit = str_repeat('b', 40);
        $app = str_repeat('4', 64);
        $web = str_repeat('5', 64);
        $this->host->setMockFile('release-tip', $commit);
        $this->host->setMockFile('release-fetched', $commit);
        $this->host->setMockFile('release-tree', "100644 blob {$commit}\tapp/Version.php\n");
        $this->host->setMockFile('git-blob-'.$commit, '<?php');
        $this->host->setMockFile('service-app-new-id', $app);
        $this->host->setMockFile('container-'.$app.'-spec', 'app-spec');
        $this->host->setMockFile('container-'.$app.'-status', 'healthy');
        $this->host->setMockFile('container-'.$app.'-image', 'sha256:'.str_repeat('0', 64));
        $this->host->setMockFile('service-web-new-id', $web);
        $this->host->setMockFile('container-'.$web.'-spec', 'web-spec');
        $this->host->setMockFile('container-'.$web.'-status', 'healthy');
        $this->host->setMockFile('container-'.$web.'-image', 'sha256:'.str_repeat('0', 64));
        $this->host->setMockFile('systemd-enrollment-registry', $this->enrollment->registry);

        try {
            $password = 'synthetic owner password';
            $install = $this->enrollment->freshInstall($password);
            $install->setTimeout(15);

            try {
                $install->run();
            } catch (ProcessTimedOutException $timedOut) {
                $folder = $this->installation->docker->folder;
                $logs = array_filter([$folder.'/systemd-run.log', $folder.'/git-calls.log', $folder.'/calls.log'], File::exists(...));
                $trace = array_map(fn (string $file) => File::get($file), $logs);
                self::fail($timedOut->getMessage()."\n".implode("\n", $trace));
            }

            $status = $install->getOutput().$install->getErrorOutput();
            $this->assertTrue($install->isSuccessful(), $status);
            $reservation = File::directories($this->enrollment->registry)[0];
            $instance = $this->enrollment->instance($reservation);
            $this->assertSame($commit."\n", File::get($instance.'/state/healthy'));
            $published = File::json($statusFolder.'/update.json');
            $this->assertSame($commit, $published['commit']);
            $this->assertSame('done', $published['step']);
            $calls = $this->installation->docker->calls();
            $healthProbe = array_find_key($calls, fn (string $call) => str_contains($call, '54700/login'));
            $provisioning = array_find_key($calls, fn (string $call) => str_contains($call, 'access:owner-provision'));
            $this->assertNotNull($healthProbe);
            $this->assertNotNull($provisioning);
            $this->assertGreaterThan($healthProbe, $provisioning);
            $this->assertSame($commit."\n", File::get($instance.'/state/owner-provisioned'));
            $this->assertSame($password."\n", File::get($this->installation->docker->folder.'/owner-provisioning-input'));
            $this->assertStringNotContainsString($password, $status);
            $this->assertStringNotContainsString($password, implode("\n", $this->installation->docker->calls()));
            $this->assertSame("denied\n", File::get($instance.'/state/session-admission'));
        } finally {
            $this->stopMockSupervisor();
        }
    }

    private function stopMockSupervisor(): void
    {
        $pid = $this->installation->docker->folder.'/systemd-run-pid';

        if (File::exists($pid)) {
            posix_kill((int) File::get($pid), SIGTERM);
        }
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
            $this->host->setMockFile('container-'.$id.'-status', 'healthy');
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
        File::put($folder.'/'.$reference, $this->sealForOwner($reference, (string) base64_decode($key, true), 2));
        $this->host->setMockFile('volume-list', "orchard-database\norchard-credentials");
        $this->host->setMockFile('reviewed-credential-image', 'sha256:'.str_repeat('d', 64));
    }

    private function sealForOwner(string $reference, string $key, int $owner): string
    {
        $randomPrefix = str_repeat('n', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            'synthetic secret',
            $reference.'|user:'.$owner.'|github',
            $randomPrefix,
            $key,
        );

        return $randomPrefix.$sealed;
    }

    private function projectContainer(string $id, string $service): void
    {
        $this->host->setMockFile('container-'.$id.'-service', $service);
        $this->host->setMockFile('container-'.$id.'-spec', $service.'-specification');
        $this->host->setMockFile('container-'.$id.'-status', 'running');
        $this->host->setMockFile('container-'.$id.'-restart', 'unless-stopped');
    }
}
