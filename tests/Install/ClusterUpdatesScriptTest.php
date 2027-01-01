<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

#[TestSubject('scripts/lib/cluster-updates.sh')]
final class ClusterUpdatesScriptTest extends EngineTestCase
{
    private const string INSTALLED = '1111111111111111111111111111111111111111';

    /**
     * A kubectl that names the cluster k3s, runs what goes to the app in the folder pod and answers the rest with nothing.
     */
    private const string KUBECTL = <<<'SH'
        #!/bin/sh
        echo "$*" >> "$HOME/calls"
        case "$*" in
            'config current-context') echo k3s-here ;;
            *'get service kube-dns'*) echo 10.43.0.10 ;;
            *'get pods --field-selector=status.phase=Pending '*)
                [ ! -f "$HOME/disk-pending" ] || printf 'postgres-0\t postgres\t%s\n' \
                    '0/1 nodes are available: 1 Insufficient ephemeral-storage.' ;;
            *'logs journal-signal-check') echo refused ;;
            *' exec postgres-0 '*'select 1') [ ! -f "$HOME/database-hangs" ] ;;
            *'delete pod postgres-0'*) [ -f "$HOME/database-stays-away" ] || rm -f "$HOME/database-hangs" ;;
            *' exec postgres-0 '*) echo 'a dump of the database' ;;
            *'get pods -l journal-role=app,journal-release='*) echo journal-app-ready ;;
            *' exec deployment/app '*'about --only=environment --json') echo '{"environment":{"maintenance_mode":false}}' ;;
            *' exec -i journal-0 '*'php artisan'*) ;;
            *' exec -i journal-0 '*)
                while [ "$1" != -- ]; do shift; done
                shift 3
                code=$(printf '%s' "$1" | sed "s#/app/storage/installation#$HOME/pod#")
                shift
                exec sh -c "$code" "$@"
                ;;
        esac
        SH;

    private const string HELM = <<<'SH'
        #!/bin/sh
        case "$1" in
            version) echo v3.19.0; exit 0 ;;
            status) echo '{"version": 7}'; exit 0 ;;
        esac
        echo "helm $*" >> "$HOME/calls"
        while [ $# -gt 0 ]; do
            if [ "$1" = --values ]; then cp "$2" "$HOME/chart-values.json"; fi
            if [ "$1" = stage=update ] && [ -f "$HOME/breaks" ]; then exit 1; fi
            shift
        done
        SH;

    private RecordedDocker $docker;

    private string $folder;

    private string $commit;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFile(dirname(__DIR__).'/Recordings/Cluster/docker.json');
        $this->docker->addExecutable('kubectl', self::KUBECTL);
        $this->docker->addExecutable('helm', self::HELM);
        $this->docker->addExecutable('k3s', "#!/bin/sh\necho \"k3s \$*\" >> \"\$HOME/calls\"\ncat > /dev/null\n");
        $this->docker->addExecutable('sudo', "#!/bin/sh\nexec \"\$@\"\n");
        $disk = '/dev/disk 104857600 52428800 52428800 50% /';
        $this->docker->addExecutable('df', "#!/bin/sh\necho head\necho '{$disk}'\n");

        $repository = new ReleaseRepository($this->docker->home);

        $this->commit = $repository->addProjectFiles([
            '.env.example',
            'compose.yaml',
            'update.sh',
            'scripts',
            'installer',
            'resources/terminal/lib/texts.sh',
            'resources/terminal/texts.tsv',
        ])->publish();

        $this->folder = "{$this->docker->home}/journal";

        foreach (['scripts', 'installer', 'resources/terminal'] as $copied) {
            File::copyDirectory(dirname(__DIR__, 2)."/{$copied}", "{$this->folder}/{$copied}");
        }

        File::copy(dirname(__DIR__, 2).'/update.sh', "{$this->folder}/update.sh");
        File::ensureDirectoryExists("{$this->docker->home}/pod/requests");
        File::ensureDirectoryExists("{$this->docker->home}/pod/reports");
        File::put("{$this->folder}/.installed-commit", self::INSTALLED."\n");
        File::put("{$this->folder}/.env", implode("\n", [
            'JOURNAL_PLACE=cluster',
            'JOURNAL_CLUSTER=k3s-here',
            'JOURNAL_NAMESPACE=agent-journal',
            'JOURNAL_ADDRESS=https://journal.example.com',
            'JOURNAL_DOMAIN=journal.example.com',
            "JOURNAL_REPOSITORY={$repository->address()}",
            'JOURNAL_BRANCH=version-6',
            '',
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    public function test_an_update_asked_for_in_the_journal_runs_and_the_journal_reads_how_it_went(): void
    {
        File::put("{$this->docker->home}/pod/requests/request", "yes\n");

        $run = $this->round();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $status = File::get("{$this->docker->home}/pod/reports/status");

        $this->assertStringContainsString("installed={$this->commit}", $status);
        $this->assertStringContainsString('result=updated', $status);
        $this->assertFileDoesNotExist("{$this->docker->home}/pod/requests/request");
    }

    public function test_a_pod_that_waits_for_a_full_disk_stands_in_the_report_of_the_services(): void
    {
        File::put("{$this->docker->home}/disk-pending", '');

        $this->round();

        $this->assertStringContainsString(
            "postgres-0.postgres\tpostgres\t1\texited\t\t\t0\t0\tdisk\tfailed",
            File::get("{$this->docker->home}/pod/reports/services"),
        );
    }

    public function test_a_round_nothing_was_asked_in_leaves_a_request_that_comes_meanwhile(): void
    {
        $this->round();

        File::put("{$this->docker->home}/pod/requests/request", "yes\n");

        $this->assertStringContainsString('installed='.self::INSTALLED, File::get("{$this->docker->home}/pod/reports/status"));
        $this->assertFileExists("{$this->docker->home}/pod/requests/request");
    }

    public function test_a_request_of_two_lines_is_refused_and_goes(): void
    {
        File::put("{$this->docker->home}/pod/requests/request", "yes\nyes\n");

        $run = $this->round();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('installed='.self::INSTALLED, File::get("{$this->docker->home}/pod/reports/status"));
        $this->assertFileDoesNotExist("{$this->docker->home}/pod/requests/request");
    }

    public function test_a_change_of_an_extension_a_registry_rules_out_is_taken_and_refused_with_its_reason(): void
    {
        $id = str_repeat('a', 26);

        File::append("{$this->folder}/.env", "JOURNAL_IMAGE_REGISTRY=registry.example.com/journal\n");
        File::put("{$this->docker->home}/pod/requests/extension-request", "install {$id} {$id}\n");

        $this->round();

        $status = File::get("{$this->docker->home}/pod/reports/status");

        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('reason=unsupported', $status);
        $this->assertStringContainsString('change=install', $status);
        $this->assertFileDoesNotExist("{$this->docker->home}/pod/requests/extension-request");
        $this->assertStringNotContainsString('journal:extension-files', File::get("{$this->docker->home}/calls"));
    }

    public function test_a_change_the_journal_still_holds_after_it_ran_goes_and_never_runs_again(): void
    {
        $line = 'install '.str_repeat('a', 26).' '.str_repeat('b', 26);

        File::ensureDirectoryExists("{$this->folder}/.update");
        File::put("{$this->folder}/.update/change-taken", "{$line}\n");
        File::put("{$this->docker->home}/pod/requests/extension-request", "{$line}\n");

        $this->round();

        $this->assertFileDoesNotExist("{$this->docker->home}/pod/requests/extension-request");
        $this->assertStringNotContainsString('change=install', File::get("{$this->docker->home}/pod/reports/status"));
    }

    /**
     * @param  'request'|'extension-request'  $request
     */
    #[TestWith(['request', [
        'cat' => 17,
        'date' => 8,
        'grep' => 25,
        'head' => 9,
        'kubectl' => 9,
        'mkfifo' => 9,
        'mktemp' => 9,
        'mv' => 8,
        'rm' => 9,
        'sed' => 25,
        'sleep' => 60,
        'tail' => 9,
        'tar' => 5,
        'wc' => 15,
    ]], 'an update')]
    #[TestWith(['extension-request', [
        'cat' => 51,
        'date' => 6,
        'grep' => 20,
        'head' => 25,
        'kubectl' => 25,
        'mkfifo' => 25,
        'mktemp' => 25,
        'mv' => 6,
        'rm' => 25,
        'sed' => 37,
        'sleep' => 60,
        'tail' => 25,
        'tar' => 5,
        'wc' => 31,
    ]], 'a change of an extension')]
    public function test_an_unchanged_minute_starts_no_more_programs_than_this(string $request, array $most): void
    {
        $line = $request === 'request' ? 'yes' : 'install '.str_repeat('a', 26).' '.str_repeat('b', 26);

        posix_mkfifo("{$this->docker->home}/release", 0600);

        File::put("{$this->folder}/update.sh", "mkdir -p .update/lock .update/extension\necho 'build ' > .update/lock/phase\n"
            ."echo build > .update/extension/step\necho building\nread -r done < \"\$HOME/release\"\n");
        File::put("{$this->docker->home}/pod/requests/{$request}", "{$line}\n");

        $this->docker->countPrograms("cp \"\$HOME/pod/reports/status\" \"\$HOME/seen\"\necho done > \"\$HOME/release\"\n");

        $run = $this->round();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $counts = $this->docker->programsOfTheMinute();

        foreach ($counts as $program => $count) {
            $this->assertLessThanOrEqual($most[$program] ?? 0, $count, "{$program}: ".json_encode($counts));
        }

        preg_match('/^beat=(\d+)$/m', File::get("{$this->docker->home}/seen"), $beat);
        preg_match('/^started=(\d+)$/m', File::get("{$this->docker->home}/seen"), $started);

        // The journal takes an updater for stopped after thirty seconds without a heartbeat.
        $this->assertGreaterThan((int) $started[1] + 40, (int) $beat[1]);
    }

    public function test_a_stop_asked_while_a_change_runs_reaches_it(): void
    {
        $change = str_repeat('b', 26);

        File::put("{$this->folder}/update.sh", "sleep 1\necho {$change} > \"\$HOME/pod/requests/extension-stop\"\n"
            ."for look in \$(seq 200); do [ ! -f .update/requests/extension-stop ] || { echo seen > \"\$HOME/seen\"; exit; }; "
            ."sleep 0.1; done\n");
        File::put("{$this->docker->home}/pod/requests/extension-request", 'install '.str_repeat('a', 26)." {$change}\n");

        $this->round();

        $this->assertFileExists("{$this->docker->home}/seen");
    }

    public function test_a_line_written_while_an_update_runs_reaches_the_journal_before_it_ends(): void
    {
        File::put("{$this->folder}/update.sh", "sleep 2\necho halfway\n"
            ."for look in \$(seq 200); do ! grep -qx halfway \"\$HOME/pod/reports/last.log\" || "
            ."{ echo seen > \"\$HOME/seen\"; exit; }; sleep 0.1; done\n");
        File::put("{$this->docker->home}/pod/requests/request", "yes\n");

        $this->round();

        $this->assertFileExists("{$this->docker->home}/seen");
    }

    /**
     * @return ShellRun
     */
    private function round(): ShellRun
    {
        return $this->docker->run("{$this->folder}/scripts/updater.sh", ['UPDATER_ROUND' => 'once']);
    }
}
