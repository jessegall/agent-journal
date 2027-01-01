<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\RunsAgentScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The migrations of an update in a cluster, beside a mock php that says whether a table has to change.
 */
#[TestSubject('installer/helm/journal/files/migrate.sh')]
final class MigrateJobScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    #[TestWith([0, 1, 'yes', ['migrate --force --isolated']], 'no table changes')]
    #[TestWith([1, 0, 'yes', ['migrate --force --isolated']], 'a change the installed release can go on beside')]
    #[TestWith([1, 1, 'yes', ['down', 'migrate --force --isolated']], 'a table changes during an update')]
    #[TestWith([1, 1, 'no', ['down', 'migrate --force --isolated', 'up']], 'a table changes during installation')]
    public function test_requests_wait_only_for_migrations_the_installed_release_cannot_go_on_beside(
        int $status,
        int $check,
        string $hold,
        array $commands,
    ): void {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'php', <<<SH
            [ "\$1" != -r ] || exit 0
            shift
            case "\$1" in migrate:status) exit {$status} ;; journal:*) exit {$check} ;; esac
            echo "\$*" >> {$folder}/commands
            SH);

        $script = base_path('installer/helm/journal/files/migrate.sh');
        $environment = $this->environmentIn($folder) + ['JOURNAL_HOLD_AFTER_MIGRATION' => $hold];
        $run = Process::env($environment)->run(['sh', $script]);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame($commands, File::lines("{$folder}/commands")->filter()->values()->all());
    }

    #[TestWith(['SQLSTATE[08006] Connection refused'])]
    #[TestWith(['SQLSTATE[40P01] deadlock detected'])]
    public function test_migrations_wait_for_the_database_and_run_again_when_they_lose_it_or_meet_a_change(
        string $error,
    ): void {
        $folder = $this->scriptFolder();
        $this->addCommand($folder, 'sleep', "echo \"wait \$1\" >> {$folder}/commands");

        $this->addCommand($folder, 'php', <<<SH
            if [ "\$1" = -r ]; then
                echo reach >> {$folder}/commands
                [ -f {$folder}/reached ] || { : > {$folder}/reached; echo refused; exit 1; }
                exit 0
            fi
            shift
            case "\$1" in migrate:status) exit 0 ;; esac
            echo "\$1" >> {$folder}/commands
            [ -f {$folder}/lost ] || { : > {$folder}/lost; echo '{$error}'; exit 1; }
            SH);

        $script = base_path('installer/helm/journal/files/migrate.sh');
        $run = Process::env($this->environmentIn($folder))->run(['sh', $script]);

        $this->assertTrue($run->successful(), $run->errorOutput());

        $this->assertSame(
            ['reach', 'wait 3', 'reach', 'migrate', 'reach', 'migrate'],
            File::lines("{$folder}/commands")->filter()->values()->all(),
        );
    }

    public function test_migrations_that_fail_end_the_job_with_that_and_the_journal_goes_on(): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'php', <<<SH
            [ "\$1" != -r ] || exit 0
            shift
            case "\$1" in journal:*) exit 1 ;; esac
            echo "\$1" >> {$folder}/commands
            case "\$1" in migrate*) exit 1 ;; esac
            SH);

        $script = base_path('installer/helm/journal/files/migrate.sh');
        $environment = $this->environmentIn($folder) + ['JOURNAL_HOLD_AFTER_MIGRATION' => 'yes'];
        $run = Process::env($environment)->run(['sh', $script]);

        $this->assertFalse($run->successful());
        $this->assertSame('up', File::lines("{$folder}/commands")->filter()->last());
    }
}
