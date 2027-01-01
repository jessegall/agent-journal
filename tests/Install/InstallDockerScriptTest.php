<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The installer's steps that install Docker Engine, run for real in a shell with mocks of the screens, the user's id,
 * sudo and the package commands.
 */
#[TestSubject('installer/lib/install-docker.sh')]
final class InstallDockerScriptTest extends EngineTestCase
{
    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_root_gets_the_rights_without_a_password_screen(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'rights', ['USER_ID' => '0']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/shown");
    }

    public function test_a_user_whose_sudo_remembers_the_password_sees_no_password_screen(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'rights', [
            'USER_ID' => '1000',
            'SUDO_REMEMBERS' => 'yes',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/shown");
    }

    public function test_a_user_without_a_remembered_password_sees_the_password_screen_once_and_types_it_for_sudo(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'rights', ['USER_ID' => '1000']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-permission'], file("{$docker->home}/shown", FILE_IGNORE_NEW_LINES));
        $this->assertSame(['password-typed', 'rights-kept'], file("{$docker->home}/ran", FILE_IGNORE_NEW_LINES));
        $this->assertSame(
            ['question', 'Install Docker?', 'permission_step', 'Your journal needs it.', 'accept', 'Install', 'refuse', 'Back'],
            file("{$docker->home}/values", FILE_IGNORE_NEW_LINES),
        );
    }

    public function test_refusing_the_question_asks_for_no_password(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'rights', ['USER_ID' => '1000', 'CHOICE' => 'back']);

        $this->assertSame(1, $run->exitCode);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
    }

    public function test_the_engine_is_set_up_in_one_go_with_what_it_prints_in_the_log(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'engine', []);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('', $run->output);

        $actual = file("{$docker->home}/engine.log", FILE_IGNORE_NEW_LINES);

        $this->assertSame(['source-added-for-ubuntu', 'packages-installed', 'docker-enable'], $actual);
    }

    public function test_a_step_that_fails_stops_the_engine_before_docker_is_started(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'engine', ['FAIL_AT' => 'packages']);

        $this->assertNotSame(0, $run->exitCode);

        $actual = file("{$docker->home}/engine.log", FILE_IGNORE_NEW_LINES);

        $this->assertSame(['source-added-for-ubuntu', 'packages-installed'], $actual);
    }

    public function test_compose_is_installed_from_dockers_source_with_what_it_prints_in_the_log(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'compose', []);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $actual = file("{$docker->home}/compose.log", FILE_IGNORE_NEW_LINES);

        $this->assertSame(['source-added-for-ubuntu', 'compose-installed'], $actual);
    }

    public function test_root_gets_the_agents_profile_added_without_a_password_screen(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'profile', ['USER_ID' => '0']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/shown");
        $this->assertSame(['profile-added'], file("{$docker->home}/ran", FILE_IGNORE_NEW_LINES));
    }

    public function test_a_host_that_limits_user_namespaces_gets_the_profile_of_projects_docker(): void
    {
        $docker = $this->world();
        $limit = "{$docker->home}/limit";
        file_put_contents($limit, "1\n");

        $run = $this->step($docker, 'project-profile', [
            'USER_ID' => '0',
            'JOURNAL_NAMESPACE_LIMIT' => $limit,
            'JOURNAL_APPARMOR_FOLDER' => "{$docker->home}/apparmor",
        ]);

        $ran = file("{$docker->home}/ran", FILE_IGNORE_NEW_LINES);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringStartsWith('apparmor_parser -r ', $ran[0]);
        $this->assertStringEndsWith('.docker/project/apparmor-rootlesskit', $ran[0]);
        $this->assertStringEndsWith("{$docker->home}/apparmor/journal-rootlesskit", $ran[1]);
    }

    public function test_a_host_that_allows_user_namespaces_gets_no_profile_for_projects_docker(): void
    {
        $docker = $this->world();
        $limit = "{$docker->home}/limit";
        file_put_contents($limit, "0\n");

        $run = $this->step($docker, 'project-profile', ['USER_ID' => '0', 'JOURNAL_NAMESPACE_LIMIT' => $limit]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
    }

    public function test_quitting_removes_the_docker_the_installer_installed(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'remove', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
        ]);

        $ran = (string) file_get_contents("{$docker->home}/ran");

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringContainsString('docker-ce', $ran);
        $this->assertStringContainsString('docker.list', $ran);
        $this->assertFileDoesNotExist("{$docker->home}/work/docker-installed");
    }

    public function test_quitting_never_touches_a_docker_that_was_there_before(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'remove', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
            'INSTALLED' => 'none',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
    }

    public function test_quitting_never_removes_docker_packages_that_were_there_before_the_run(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'remove', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
            'DOCKER_PRESENT' => 'yes',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
    }

    public function test_quitting_after_adding_only_compose_removes_compose_and_keeps_docker(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'remove', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
            'INSTALLED' => 'apt-compose',
        ]);

        $ran = (string) file_get_contents("{$docker->home}/ran");

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringContainsString('docker-compose-plugin', $ran);
        $this->assertStringNotContainsString('docker-ce', $ran);
    }

    public function test_a_removal_that_fails_still_lets_the_stop_finish(): void
    {
        $docker = $this->world();

        $environment = [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
            'FAIL_AT' => 'removal',
        ];

        $run = $this->step($docker, 'remove', $environment);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/work/docker-installed");
    }

    public function test_without_administrator_rights_the_removal_is_left_to_the_user(): void
    {
        $docker = $this->world();

        $environment = [
            'USER_ID' => '1000',
            'SUDO_REMEMBERS' => 'no',
            'INSTALL_WORK' => "{$docker->home}/work",
        ];

        $run = $this->step($docker, 'remove', $environment);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
        $this->assertFileDoesNotExist("{$docker->home}/work/docker-installed");
    }

    public function test_removing_docker_waits_for_a_package_step_still_running(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'remove', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertStringContainsString('DPkg::Lock::Timeout', (string) file_get_contents("{$docker->home}/ran"));
    }

    public function test_go_on_shows_the_guide_again_while_docker_is_not_installed(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'guide', [
            'CHOICE' => 'go_on',
            'GUIDES_BEFORE_DOCKER' => '3',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $actual = file("{$docker->home}/shown", FILE_IGNORE_NEW_LINES);

        $this->assertSame(
            ['install-guide', 'install-guide', 'install-guide'],
            $actual,
        );
    }

    public function test_docker_that_refuses_the_user_shows_how_to_join_its_group_and_stops_the_install(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'access', ['CHOICE' => 'close']);

        $this->assertSame(1, $run->exitCode);
        $this->assertSame(['docker-access'], file("{$docker->home}/shown", FILE_IGNORE_NEW_LINES));
    }

    public function test_go_on_with_docker_installed_shows_the_guide_once(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'guide', ['CHOICE' => 'go_on']);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['install-guide'], file("{$docker->home}/shown", FILE_IGNORE_NEW_LINES));
    }

    public function test_a_finished_install_keeps_the_docker_it_installed(): void
    {
        $docker = $this->world();

        $run = $this->step($docker, 'keep', [
            'USER_ID' => '0',
            'INSTALL_WORK' => "{$docker->home}/work",
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertFileDoesNotExist("{$docker->home}/ran");
    }

    public function test_a_downloaded_docker_desktop_passes_when_its_digest_stands_in_the_list(): void
    {
        $docker = $this->world();
        $digest = $this->download($docker, 'desktop');

        file_put_contents("{$docker->home}/download/checksums.txt", str_repeat('0', 64)."  Docker.zip\n{$digest} *Docker.dmg\n");

        $run = $this->step($docker, 'checksum', ['DOWNLOAD_DIGEST' => $digest]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
    }

    public function test_a_downloaded_docker_desktop_fails_when_the_list_gives_another_digest(): void
    {
        $docker = $this->world();

        $digest = $this->download($docker, 'desktop');

        file_put_contents("{$docker->home}/download/checksums.txt", str_repeat('0', 64)."  Docker.dmg\n");

        $run = $this->step($docker, 'checksum', ['DOWNLOAD_DIGEST' => $digest]);

        $this->assertSame(1, $run->exitCode);
    }

    /**
     * Writes a Docker.dmg holding the text into the download folder of the world; its digest.
     */
    private function download(RecordedDocker $docker, string $text): string
    {
        $folder = "{$docker->home}/download";

        mkdir($folder);

        file_put_contents("{$folder}/Docker.dmg", $text);

        return hash('sha256', $text);
    }

    /**
     * Runs one Docker step of the installer in the world, with the given values for its mocks.
     *
     * @param  RecordedDocker  $docker
     * @param  string  $step
     * @param  array<string, string>  $environment
     * @return ShellRun
     */
    private function step(RecordedDocker $docker, string $step, array $environment): ShellRun
    {
        return $docker->run(dirname(__DIR__).'/Fixtures/Install/docker-steps.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => $step,
            ...$environment,
        ]);
    }

    /**
     * A shell world without docker, as on a machine where Docker is about to be installed.
     */
    private function world(): RecordedDocker
    {
        $this->docker = RecordedDocker::missing();

        return $this->docker;
    }
}
