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

    #[TestWith([0, 'yes', ['migrate --force --isolated']], 'no table changes')]
    #[TestWith([1, 'no', ['down', 'migrate --force --isolated', 'up']], 'a table changes during installation')]
    #[TestWith([1, 'yes', ['down', 'migrate --force --isolated']], 'a table changes during an update')]
    public function test_requests_wait_for_pending_migrations(int $status, string $hold, array $commands): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'php', <<<SH
            shift
            case "\$1" in migrate:status) exit {$status} ;; esac
            echo "\$*" >> {$folder}/commands
            SH);

        $script = base_path('installer/helm/journal/files/migrate.sh');
        $environment = $this->environmentIn($folder) + ['JOURNAL_HOLD_AFTER_MIGRATION' => $hold];
        $run = Process::env($environment)->run(['sh', $script]);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame($commands, File::lines("{$folder}/commands")->filter()->values()->all());
    }

    public function test_migrations_that_fail_end_the_job_with_that_and_the_journal_goes_on(): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'php', <<<SH
            shift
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
