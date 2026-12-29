<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/cluster-removal.sh')]
final class ClusterRemovalScriptTest extends EngineTestCase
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
     * What kubectl, helm and k3s were asked, a line each.
     */
    private function calls(): string
    {
        return File::get("{$this->docker->home}/calls");
    }
}
