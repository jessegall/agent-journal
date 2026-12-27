<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * Updates a journal in a cluster with the real update.sh and updater.sh, against a kubectl whose journal pod is a folder of
 * this machine and a helm that notes what it is asked.
 */
#[ScriptTest('scripts/lib/cluster-update.sh')]
#[ScriptTest('scripts/lib/cluster-updates.sh')]
#[ScriptTest('scripts/lib/cluster-removal.sh')]
final class ClusterUpdateScriptTest extends EngineTestCase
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
            *'logs journal-signal-check') echo refused ;;
            *' exec postgres-0 '*'select 1') [ ! -f "$HOME/database-hangs" ] ;;
            *'delete pod postgres-0'*) [ -f "$HOME/database-stays-away" ] || rm -f "$HOME/database-hangs" ;;
            *' exec postgres-0 '*) echo 'a dump of the database' ;;
            *' exec -i journal-0 '*'php artisan'*) ;;
            *' exec -i journal-0 '*)
                while [ "$1" != -- ]; do shift; done
                shift 3
                code=$(printf '%s' "$1" | sed "s#/app/storage/installation/updates#$HOME/pod#")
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
        File::ensureDirectoryExists("{$this->docker->home}/pod");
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

    public function test_an_update_backs_the_database_up_and_puts_the_new_release_in_the_cluster(): void
    {
        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertSame($this->commit, trim(File::get("{$this->folder}/.installed-commit")));

        $backups = File::glob("{$this->folder}/backups/*-".self::INSTALLED.'.sql.gz');

        $this->assertCount(1, $backups);
        $this->assertStringContainsString('a dump of the database', (string) gzdecode(File::get($backups[0])));

        $values = File::json("{$this->docker->home}/chart-values.json");

        $this->assertSame($this->commit, $values['commit']);
        $this->assertSame('Unconfined', $values['appArmor']);
        $this->assertSame('journal.example.com', $values['ingress']['host']);

        $calls = $this->calls();

        $this->assertStringContainsString('stage=beside', $calls);
        $this->assertGreaterThan(strpos($calls, 'stage=beside'), strpos($calls, 'stage=update'));
        $this->assertStringNotContainsString('php artisan down', $calls);
        $this->assertStringNotContainsString('helm rollback', $calls);
    }

    public function test_an_update_starts_a_database_that_hangs_again_as_the_new_release_describes_it(): void
    {
        File::put("{$this->docker->home}/database-hangs", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertSame($this->commit, trim(File::get("{$this->folder}/.installed-commit")));

        $calls = $this->calls();

        $this->assertStringNotContainsString('journal:running-work', $calls);
        $this->assertStringContainsString('--show-only templates/data.yaml', $calls);
        $this->assertGreaterThan(strpos($calls, 'delete pod postgres-0'), strpos($calls, 'pg_dump'));
    }

    public function test_a_database_that_stays_away_leaves_the_running_release_as_it_is(): void
    {
        File::put("{$this->docker->home}/database-hangs", '');
        File::put("{$this->docker->home}/database-stays-away", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertStringNotContainsString('stage=beside', $this->calls());
        $this->assertStringNotContainsString('pg_dump', $this->calls());
    }

    public function test_a_journal_that_cannot_say_whether_work_runs_is_named_by_its_cause_alone(): void
    {
        $answer = '[2026-12-26 23:04:35] production.ERROR: The port is closed (Connection: pgsql) {"exception":"trace"}';
        $asked = "*' exec -i journal-0 '*'php artisan'*) ";

        $this->docker->addExecutable(
            'kubectl',
            str_replace("{$asked};;", "{$asked}echo '{$answer}'; exit 1 ;;", self::KUBECTL),
        );

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('The port is closed', $run->errorOutput);
        $this->assertStringNotContainsString('production.ERROR', $run->errorOutput);
        $this->assertStringNotContainsString('exception', $run->errorOutput);
        $this->assertStringNotContainsString('Work still runs', $run->errorOutput);
    }

    public function test_a_machine_without_docker_builds_its_updates_and_leaves_nothing_of_them_when_the_journal_goes(): void
    {
        $world = WorldWithoutDocker::of($this->docker);

        $run = $this->docker->run("{$this->folder}/update.sh", $world->settings());

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $this->assertSame(
            [
                "journal/app:{$this->commit}",
                "journal/credentials:{$this->commit}",
                "journal/web:{$this->commit}",
                "journal/hooks:{$this->commit}",
            ],
            $world->images(),
        );

        $this->docker->run("{$this->folder}/scripts/uninstall.sh", $world->settings());

        $this->assertDirectoryDoesNotExist("{$this->docker->home}/build");
        $this->assertDirectoryDoesNotExist($this->folder);
    }

    public function test_a_release_that_does_not_start_makes_way_for_the_one_before_it(): void
    {
        File::put("{$this->docker->home}/breaks", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertStringContainsString('helm rollback journal 7 --namespace agent-journal', $this->calls());
        $this->assertGreaterThan(strpos($this->calls(), 'rollback'), strrpos($this->calls(), 'php artisan up'));
    }

    public function test_a_release_that_did_not_start_leaves_no_images_and_those_of_the_running_one_stay(): void
    {
        File::put("{$this->docker->home}/breaks", '');

        $this->docker->run("{$this->folder}/update.sh");

        $calls = implode("\n", $this->docker->calls());

        preg_match_all('#image rm \S*/(app|credentials|web):(\S+)#', $calls, $removed);

        $this->assertSame(['app', 'credentials', 'web'], $removed[1]);
        $this->assertNotContains(self::INSTALLED, $removed[2]);
    }

    public function test_an_update_asked_for_in_the_journal_runs_and_the_journal_reads_how_it_went(): void
    {
        File::put("{$this->docker->home}/pod/request", "yes\n");

        $run = $this->round();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $status = File::get("{$this->docker->home}/pod/status");

        $this->assertStringContainsString("installed={$this->commit}", $status);
        $this->assertStringContainsString('result=updated', $status);
        $this->assertFileDoesNotExist("{$this->docker->home}/pod/request");
    }

    public function test_a_round_nothing_was_asked_in_leaves_a_request_that_comes_meanwhile(): void
    {
        $this->round();

        File::put("{$this->docker->home}/pod/request", "yes\n");

        $this->assertStringContainsString('installed='.self::INSTALLED, File::get("{$this->docker->home}/pod/status"));
        $this->assertFileExists("{$this->docker->home}/pod/request");
    }

    public function test_a_kubectl_that_uses_another_cluster_now_changes_nothing(): void
    {
        $this->docker->addExecutable('kubectl', str_replace('k3s-here', 'work', self::KUBECTL));

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringNotContainsString('helm ', $this->calls());
    }

    public function test_a_factory_reset_starts_the_journal_anew_on_empty_volumes(): void
    {
        $run = $this->docker->run("{$this->folder}/scripts/factory-reset.sh");

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $calls = $this->calls();

        $this->assertLessThan(strpos($calls, 'stage=data'), strpos($calls, 'delete pvc --all'));
        $this->assertLessThan(strpos($calls, 'stage=serve'), strpos($calls, 'stage=schema'));
    }

    public function test_an_uninstall_removes_the_journal_with_its_namespace_and_its_folder(): void
    {
        File::put("{$this->folder}/compose.yaml", "services: {}\n");

        $run = $this->docker->run("{$this->folder}/scripts/uninstall.sh");

        $this->assertStringContainsString('delete namespace agent-journal', $this->calls(), $run->errorOutput);
        $this->assertDirectoryDoesNotExist($this->folder);
    }

    /**
     * @return ShellRun
     */
    private function round(): ShellRun
    {
        return $this->docker->run("{$this->folder}/scripts/updater.sh", ['UPDATER_ROUND' => 'once']);
    }

    /**
     * What kubectl, helm and k3s were asked, a line each.
     */
    private function calls(): string
    {
        return File::get("{$this->docker->home}/calls");
    }
}
