<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The one-line installer run for real against a mock Docker: it fetches the branch into a new folder, writes the
 * settings with fresh keys and lets the updater do the install, refuses a folder that exists and says when the
 * install failed.
 */
#[TimeLimit(seconds: 30, reason: 'Each test runs the real installer, which unpacks an archive and starts small programs.')]
#[OverTheWire]
final class InstallTest extends TestCase
{
    private const string TAKE_DOWN = 'down --volumes';

    private const string UPDATER_START = '--profile updater up -d --build updater';

    private const string OWNER = 'owner@journal.local';

    private const string PASSWORD = 'dummy-owner-secret-42';

    private string $scratch;

    private MockDocker $docker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scratch = sys_get_temp_dir().'/journal-install-'.bin2hex(random_bytes(6));
        File::makeDirectory("{$this->scratch}/mock", 0o755, true);
        $this->docker = new MockDocker("{$this->scratch}/mock");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->scratch);

        parent::tearDown();
    }

    public function test_a_fresh_install_writes_its_settings_and_lets_the_updater_install(): void
    {
        $install = $this->install();

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame($this->folder(), $this->setting('JOURNAL_ROOT'));
        $this->assertSame('version-6', $this->setting('JOURNAL_BRANCH'));
        $this->assertSame('contained', $this->setting('AGENTS_ARRANGEMENT'));
        $this->assertSame('compose.yaml', $this->setting('COMPOSE_FILE'));
        $this->assertStringStartsWith('base64:', $this->setting('APP_KEY'));
        $this->assertSame(32, strlen((string) base64_decode($this->credentialsKey(), true)));
        $this->assertSame('', $this->setting('INTEGRATION_CREDENTIALS_KEY'));
        $this->assertSame($this->setting('REVERB_APP_KEY'), $this->setting('VITE_REVERB_APP_KEY'));
        $this->assertNotSame('', $this->setting('REVERB_APP_ID'));
        $this->assertStringContainsString(self::UPDATER_START, $this->calls());
        $this->assertStringContainsString(self::OWNER, $install->getOutput());
    }

    public function test_the_owner_password_reaches_the_app_only_through_the_provisioning_input(): void
    {
        $install = $this->install();

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame(self::PASSWORD."\n", File::get("{$this->scratch}/mock/owner-provision-input"));
        $this->assertSame('', $this->setting('JOURNAL_OWNER_PASSWORD'));
        $this->assertStringNotContainsString(self::PASSWORD, File::get("{$this->folder()}/.env"));
        $this->assertStringNotContainsString(self::PASSWORD, $this->calls());
        $this->assertStringNotContainsString(self::PASSWORD, $install->getOutput().$install->getErrorOutput());
        $this->assertFileDoesNotExist("{$this->folder()}/.env.previous");
    }

    public function test_a_headless_install_takes_its_choices_from_the_environment_and_leaves_no_private_files(): void
    {
        $install = $this->install([
            'JOURNAL_NAME' => 'Orchard',
            'JOURNAL_OWNER_NAME' => 'Ada',
            'JOURNAL_SYSTEM_BRIDGE' => 'on',
            'TMPDIR' => $this->privateParent(),
        ]);

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame('on', $this->setting('JOURNAL_SYSTEM_BRIDGE'));
        $this->assertTrue($this->docker->wasRequested('access:owner-provision', '--name=Ada'));
        $this->assertSame('Orchard', $this->setting('JOURNAL_NAME'));
        $this->assertSame([], File::files($this->privateParent()));
        $this->assertSame([], File::directories($this->privateParent()));
        $this->assertDirectoryDoesNotExist("{$this->folder()}/installer");
    }

    public function test_the_folder_picker_is_off_unless_chosen(): void
    {
        $install = $this->install();

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame('off', $this->setting('JOURNAL_SYSTEM_BRIDGE'));
    }

    public function test_a_choice_the_journal_cannot_take_is_refused_before_anything_is_installed(): void
    {
        $install = $this->install(['JOURNAL_SYSTEM_BRIDGE' => 'maybe']);

        $this->assertFalse($install->isSuccessful());
        $this->assertDirectoryDoesNotExist($this->folder());
    }

    public function test_without_a_terminal_or_a_password_descriptor_nothing_is_installed(): void
    {
        $install = $this->install(['JOURNAL_OWNER_PASSWORD_FD' => '']);

        $this->assertFalse($install->isSuccessful());
        $this->assertDirectoryDoesNotExist($this->folder());
        $this->assertStringNotContainsString(self::UPDATER_START, $this->calls());
    }

    public function test_a_short_owner_password_is_refused_before_anything_is_installed(): void
    {
        $install = $this->install(password: 'short');

        $this->assertFalse($install->isSuccessful());
        $this->assertDirectoryDoesNotExist($this->folder());
    }

    public function test_an_existing_folder_is_left_alone_when_the_user_says_no(): void
    {
        File::makeDirectory($this->folder());

        $install = $this->install(['JOURNAL_REPLACE' => 'no']);

        $this->assertFalse($install->isSuccessful());
        $this->assertFileDoesNotExist("{$this->folder()}/.env");
        $this->assertStringNotContainsString(self::UPDATER_START, $this->calls());
    }

    public function test_an_existing_installation_is_replaced_when_the_user_says_yes(): void
    {
        File::makeDirectory($this->folder());
        File::put("{$this->folder()}/compose.yaml", '');

        $install = $this->install(['JOURNAL_REPLACE' => 'yes']);

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertStringContainsString(self::TAKE_DOWN, $this->calls());
        $this->assertStringContainsString(self::UPDATER_START, $this->calls());
    }

    public function test_a_server_names_its_settings_in_the_environment(): void
    {
        $install = $this->install(['APP_URL' => 'https://journal.example.test', 'AGENT_DAEMON_RUNTIME' => 'sysbox-runc']);

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame('https://journal.example.test', $this->setting('APP_URL'));
        $this->assertSame('sysbox-runc', $this->setting('AGENT_DAEMON_RUNTIME'));
    }

    public function test_the_agent_network_takes_a_range_no_other_network_holds(): void
    {
        $install = $this->install();

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame('172.30.210.0/24', $this->setting('JOURNAL_DOCKER_SUBNET'));
        $this->assertSame('172.30.210.10', $this->setting('JOURNAL_DOCKER_JOURNAL_ADDRESS'));
    }

    public function test_the_front_door_takes_the_first_free_port_and_the_address_follows_it(): void
    {
        $this->docker->holdPorts(54700, 54701);

        $install = $this->install(['APP_URL' => '']);

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame(
            ['54702', 'http://localhost:54702'],
            [$this->setting('APP_PORT'), $this->setting('APP_URL')],
        );
    }

    public function test_a_rootless_docker_s_socket_is_the_one_the_updater_mounts_and_the_settings_stay_private(): void
    {
        $install = $this->install(['DOCKER_HOST' => 'unix:///run/user/1000/docker.sock']);

        $this->assertTrue($install->isSuccessful(), $install->getErrorOutput());
        $this->assertSame('/run/user/1000/docker.sock', $this->setting('JOURNAL_DOCKER_SOCKET'));
        $this->assertSame(0o600, fileperms("{$this->folder()}/.env") & 0o777);
    }

    public function test_a_failed_install_ends_in_failure(): void
    {
        File::put("{$this->scratch}/mock/updater-fails", '');

        $install = $this->install();

        $this->assertFalse($install->isSuccessful());
        $this->assertFileExists("{$this->folder()}/.failed-commit");
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function install(array $environment = [], string $password = self::PASSWORD): Process
    {
        $passwordFile = "{$this->scratch}/owner-password";
        File::put($passwordFile, $password."\n");
        $script = ['sh', '-c', 'exec sh "$0" 3<"$1"', base_path('install.sh'), $passwordFile];
        $install = new Process($script, $this->scratch, [
            'JOURNAL_FOLDER' => $this->folder(),
            'JOURNAL_OWNER_PASSWORD_FD' => '3',
            ...$this->docker->environment(),
            ...$environment,
        ]);
        $install->run();

        return $install;
    }

    private function privateParent(): string
    {
        File::ensureDirectoryExists("{$this->scratch}/private");

        return "{$this->scratch}/private";
    }

    private function folder(): string
    {
        return "{$this->scratch}/journal";
    }

    /**
     * The key the installer wrote into the credential service's own settings file.
     */
    private function credentialsKey(): string
    {
        $settings = (string) file_get_contents("{$this->folder()}/.credentials.env");
        preg_match('/^INTEGRATION_CREDENTIALS_KEY=(.*)$/m', $settings, $match);

        return $match[1] ?? '';
    }

    private function setting(string $name): string
    {
        $settings = (string) file_get_contents("{$this->folder()}/.env");
        preg_match("/^{$name}=(.*)$/m", $settings, $match);

        return $match[1] ?? '';
    }

    private function calls(): string
    {
        return (string) @file_get_contents("{$this->scratch}/mock/calls.log");
    }
}
