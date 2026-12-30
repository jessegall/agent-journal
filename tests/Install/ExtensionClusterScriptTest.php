<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Extensions\ExtensionFiles;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * update.sh run for real to change an extension of a journal in the k3s of a machine without Docker, against a kubectl,
 * helm and k3s that note what they are asked.
 */
#[TestSubject('scripts/lib/extension-cluster.sh')]
final class ExtensionClusterScriptTest extends EngineTestCase
{
    private const string INSTALLED = '1111111111111111111111111111111111111111';

    private const string VERSION = '01mb0k8fad4barghyk0b5rgas3';

    private const string PACKAGE = 'acme/box-labels';

    private const string MIGRATION = '2027_01_01_000000_create_box_labels_table';

    private const string RUNNING = 'docker.io/journal/app:'.self::INSTALLED;

    /**
     * The app's image is what helm gave the cluster last. What goes into the database is kept in statements.sql.
     */
    private const string KUBECTL = <<<'SH'
        #!/bin/sh
        echo "kubectl $*" >> "$HOME/calls"
        case "$*" in
            'config current-context') echo k3s-here ;;
            *'get service kube-dns'*) echo 10.43.0.10 ;;
            *'get statefulset postgres '*) printf 'postgres:18-alpine' ;;
            *'get deployment app -o jsonpath'*) cat "$HOME/running-app" ;;
            *'get deployments,statefulsets -o json') jq -n --arg image "$(cat "$HOME/running-app")" '{items: [{image: $image}]}' ;;
            *' apply -f -') cat > "$HOME/applied" ;;
            *'logs journal-extension-data') cat "$HOME/data-answer" ;;
            *' exec -i journal-0 '*'journal:extension-removal '*) cat "$HOME/removal" ;;
            *'get deployments web reverb -o json')
                printf '{"items":[{"metadata":{"name":"web"},"spec":{"template":{"spec":{"containers":[{"name":"web","image":"journal/web:old"}]}}}}]}' ;;
            *'get pods -l journal-role=app,journal-release='*) echo journal-app-ready ;;
            *' exec deployment/app '*'about --only=environment --json') echo '{"environment":{"maintenance_mode":false}}' ;;
            *' exec -i journal-0 '*'journal:extension-files '*) cat "$HOME/handed-over" ;;
            *' exec -i postgres-0 -- psql '*'SELECT count(*)'*) echo "$(cat "$HOME/loaded" 2> /dev/null || echo 0)" ;;
            *' exec -i postgres-0 -- psql '*' -c '*) ;;
            *' exec -i postgres-0 -- env PGOPTIONS='* | *' exec -i postgres-0 -- psql '*)
                echo "-- $*" >> "$HOME/statements.sql"
                cat >> "$HOME/statements.sql"
                [ ! -f "$HOME/breaks-load" ] || case "$*" in *journal_extension_load*) exit 3 ;; esac ;;
            *' exec postgres-0 '*'pg_dump '*) echo 'a dump of the database' ;;
            *' exec -i postgres-0 -- pg_dump '*) echo 'the database of the shell' ;;
        esac
        SH;

    private const string HELM = <<<'SH'
        #!/bin/sh
        case "$1" in
            version) echo v3.19.0; exit 0 ;;
            status) echo '{"version": 7}'; exit 0 ;;
            history | get) exit 0 ;;
        esac
        echo "helm $*" >> "$HOME/calls"
        [ "$1" != rollback ] || printf '%s' "$RUNNING" > "$HOME/running-app"
        while [ $# -gt 0 ]; do
            [ "$1" != --values ] || { cp "$2" "$HOME/values.json" && jq -j .images.app "$2" > "$HOME/running-app"; }
            [ "$1" != stage=beside ] || [ ! -f "$HOME/breaks-start" ] || exit 1
            [ "$1" != stage=update ] || [ ! -f "$HOME/breaks-switch" ] || exit 1
            shift
        done
        SH;

    /**
     * A container of a try answers as the command in it would, and keeps the input it got under its name.
     */
    private const string K3S = <<<'SH'
        #!/bin/sh
        echo "k3s $*" >> "$HOME/calls"
        case "$*" in
            'ctr task rm -f journal-extension-check') touch "$HOME/removed"; exit 0 ;;
            'ctr task ls') printf 'TASK    PID    STATUS\njournal-extension-db    4321    RUNNING\n'; exit 0 ;;
            'ctr images '*) exit 0 ;;
            'ctr run '* | 'ctr task exec '*)
                [ -z "$(cat)" ] || echo 'input lost' >> "$HOME/calls"
                for word in "$@"; do
                    case $word in /try-input/*) cp "$HOME/journal/.update/work/change/input/${word##*/}" "$HOME/input" ;; esac
                done ;;
        esac
        case "$*" in
            *' journal:check-extension'*)
                [ ! -f "$HOME/on-check" ] || . "$HOME/on-check"
                [ ! -f "$HOME/breaks-check" ] || { echo 'A class of the extension is missing.'; exit 1; } ;;
            *' journal:snapshot-extension-copy') echo '{"tables":[]}' ;;
            *' journal:compare-extension-copy '*)
                cp "$HOME/input" "$HOME/compared"
                printf 'migration\t%s\ntable\tbox_labels\n' "$MIGRATION" ;;
            *' pg_dump '*'public.box_labels'*) echo 'CREATE TABLE public.box_labels ();'
                [ -f "$HOME/cuts-dump" ] || echo '-- PostgreSQL database dump complete' ;;
        esac
        SH;

    private RecordedDocker $docker;

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::missing();

        $this->docker->addExecutable('kubectl', self::KUBECTL);
        $this->docker->addExecutable('helm', self::HELM);
        $this->docker->addExecutable('k3s', self::K3S);
        $this->docker->addExecutable('sudo', "#!/bin/sh\nexec \"\$@\"\n");
        $this->docker->addExecutable('systemctl', "#!/bin/sh\nexit 1\n");
        $this->docker->addExecutable('nproc', "#!/bin/sh\necho 8\n");
        $this->diskHolds(100, 50);
        $this->memoryHolds(8);

        $this->folder = "{$this->docker->home}/journal";

        foreach (['scripts', 'installer', 'resources/terminal'] as $copied) {
            File::copyDirectory(dirname(__DIR__, 2)."/{$copied}", "{$this->folder}/{$copied}");
        }

        File::copy(dirname(__DIR__, 2).'/update.sh', "{$this->folder}/update.sh");
        File::ensureDirectoryExists("{$this->folder}/extensions");
        File::ensureDirectoryExists("{$this->folder}/.update/requests");
        File::put("{$this->folder}/.installed-commit", self::INSTALLED."\n");
        File::put("{$this->folder}/.installed-extensions", "none\n");
        File::put("{$this->docker->home}/running-app", self::RUNNING);
        File::ensureDirectoryExists("{$this->docker->home}/groups");
        File::put("{$this->docker->home}/groups/cgroup.controllers", 'cpu memory pids');

        File::put("{$this->folder}/.env", implode("\n", [
            'JOURNAL_PLACE=cluster',
            'JOURNAL_CLUSTER=k3s-here',
            'JOURNAL_NAMESPACE=agent-journal',
            'JOURNAL_ADDRESS=https://journal.example.com',
            'JOURNAL_DOMAIN=journal.example.com',
            '',
        ]));

        $this->provideBuildKit();
        $this->journalHandsOver();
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

    public function test_an_install_builds_the_app_tries_it_on_a_copy_and_switches_the_cluster_over(): void
    {
        $run = $this->change();
        $calls = $this->calls();

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput.$calls);
        $this->assertFileExists("{$this->folder}/extensions/".self::PACKAGE.'/composer.json');

        $image = $this->newImage();
        $values = File::json("{$this->docker->home}/values.json");

        $this->assertSame($image, $values['images']['app']);
        $this->assertSame('journal/web:old', $values['images']['web']);
        $this->assertSame(self::INSTALLED, $values['commit']);
        $this->assertStringEndsWith(":{$values['release']}", $image);

        $this->assertInOrder([
            "buildctl build name={$image}",
            'journal:check-extension',
            'pg_dump -U postgres -d journal',
            'journal:install-extension-tables',
            'journal:open-pages',
            'psql -q -X -v ON_ERROR_STOP=1 --single-transaction -U journal_extension_load',
            'stage=beside',
            'stage=update --set holdRuntime=true',
            "journal-role=app,journal-release={$values['release']}",
            'journal:keep-extension-tables '.self::VERSION.' box_labels',
            'k3s ctr images rm '.self::RUNNING,
        ], $calls);

        $this->assertSame(1, substr_count($calls, 'buildctl build name='));
        $this->assertStringNotContainsString('php artisan down', $calls);
        $this->assertDirectoryDoesNotExist("{$this->folder}/.update/work");
        $this->assertStringNotContainsString('none', File::get("{$this->folder}/.installed-extensions"));
    }

    public function test_the_code_of_the_extension_runs_without_a_way_out_and_with_every_limit(): void
    {
        $this->change();

        $runs = array_filter(
            explode("\n", $this->calls()),
            static fn (string $call): bool => str_starts_with($call, 'k3s ctr run ') && str_contains($call, 'php artisan'),
        );

        $this->assertCount(5, $runs);

        foreach ($runs as $call) {
            $this->assertStringContainsString('--seccomp', $call);
            $this->assertStringContainsString('--memory-limit 1073741824', $call);
            $this->assertStringContainsString('--cpus 1', $call);
            $this->assertStringContainsString('--cgroup /journal-try/', $call);
            $this->assertSame(14, substr_count($call, '--cap-drop CAP_'));
            $this->assertStringNotContainsString('--net-host', $call);
            $this->assertStringNotContainsString('--cni', $call);
            $this->assertSame(1, substr_count($call, '--mount'));
            $this->assertStringContainsString('/.update/work/change/input,dst=/try-input,options=rbind:ro ', $call);

            if (! str_contains($call, 'journal:check-extension')) {
                $this->assertStringContainsString('--with-ns network:/proc/4321/ns/net', $call);
            }
        }

        $this->assertSame('1024', trim(File::get("{$this->docker->home}/groups/journal-try/pids.max")));
    }

    public function test_the_tables_go_in_from_the_copy_and_become_those_of_the_migrator(): void
    {
        $this->change();

        $statements = File::get("{$this->docker->home}/statements.sql");

        $this->assertStringContainsString('CREATE TABLE public.box_labels ();', $statements);
        $this->assertStringContainsString('ALTER TABLE public.box_labels OWNER TO "journal_migrate";', $statements);
        $this->assertStringContainsString("('".self::MIGRATION."', (SELECT", $statements);
        $this->assertStringNotContainsString('DROP SCHEMA public', $statements);
        $this->assertStringContainsString('DB_USERNAME=journal_migrate', $this->calls());
    }

    public function test_what_a_container_of_the_try_reads_comes_from_a_file_as_k3s_loses_input(): void
    {
        $this->change();

        $this->assertSame('{"tables":[]}', trim(File::get("{$this->docker->home}/compared")));
        $this->assertStringNotContainsString('input lost', $this->calls());
    }

    public function test_an_extension_the_cluster_does_not_start_with_leaves_the_journal_as_it_was(): void
    {
        File::put("{$this->docker->home}/breaks-start", '');
        File::put("{$this->docker->home}/loaded", '1');

        $run = $this->change();
        $calls = $this->calls();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('start', $this->noted('reason'));
        $this->assertSame('yes', $this->noted('ran'));
        $this->assertNothingChanged();

        $this->assertInOrder(['stage=beside', 'helm rollback journal 7', 'k3s ctr images rm '.self::RUNNING.'-'], $calls);

        $statements = File::get("{$this->docker->home}/statements.sql");

        $this->assertStringContainsString('DROP TABLE IF EXISTS public.box_labels;', $statements);
        $this->assertStringNotContainsString('DROP SCHEMA public', $statements);
        $this->assertCount(1, File::glob("{$this->folder}/backups/*"));
    }

    public function test_an_extension_that_fails_its_check_never_reaches_the_cluster_or_the_database(): void
    {
        File::put("{$this->docker->home}/breaks-check", '');

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('check', $this->noted('reason'));
        $this->assertSame('A class of the extension is missing.', $this->noted('detail'));
        $this->assertNothingChanged();
        $this->assertStringNotContainsString('helm ', $this->calls());
        $this->assertFileDoesNotExist("{$this->docker->home}/statements.sql");
    }

    public function test_tables_that_do_not_load_are_taken_out_again_and_nothing_starts(): void
    {
        File::put("{$this->docker->home}/breaks-load", '');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('load', $this->noted('reason'));
        $this->assertNothingChanged();
        $this->assertStringNotContainsString('helm ', $this->calls());
        $this->assertStringContainsString('DROP ROLE journal_extension_load', File::get("{$this->docker->home}/statements.sql"));
    }

    public function test_stop_during_the_build_ends_it_and_puts_everything_back(): void
    {
        File::put("{$this->docker->home}/on-build", <<<'SH'
            echo yes > "$HOME/journal/.update/requests/extension-stop"
            sleep 30
            SH);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('stopped', $this->noted('reason'));
        $this->assertNothingChanged();
        $this->assertStringNotContainsString('helm ', $this->calls());
    }

    public function test_stop_ends_an_extension_that_does_not_listen_to_it(): void
    {
        File::put("{$this->docker->home}/on-check", <<<'SH'
            trap '' TERM
            rm -f "$HOME/removed"
            echo yes > "$HOME/journal/.update/requests/extension-stop"
            until [ -f "$HOME/removed" ]; do sleep 0.02; done
            exit 137
            SH);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('stopped', $this->noted('reason'));
        $this->assertNothingChanged();
    }

    public function test_a_step_ends_before_the_disk_is_so_full_that_the_cluster_ends_pods(): void
    {
        File::put("{$this->docker->home}/on-build", <<<'SH'
            printf '#!/bin/sh\necho head\necho "/dev/disk 104857600 95420416 9437184 91%% /"\n' > "$HOME/bin/df"
            sleep 30
            SH);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('space', $this->noted('reason'));
        $this->assertNothingChanged();
    }

    public function test_a_machine_without_free_memory_for_a_try_says_so_before_it_builds(): void
    {
        $this->memoryHolds(3);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('memory', $this->noted('reason'));
        $this->assertStringNotContainsString('buildctl build', $this->calls());
        $this->assertNothingChanged();
    }

    public function test_a_dump_of_the_copy_without_its_end_never_reaches_the_database(): void
    {
        File::put("{$this->docker->home}/cuts-dump", '');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('tables', $this->noted('reason'));
        $this->assertFileDoesNotExist("{$this->docker->home}/statements.sql");
        $this->assertNothingChanged();
    }

    public function test_a_disk_without_room_for_the_build_above_that_refuses_before_it_builds(): void
    {
        $this->diskHolds(100, 12);

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertSame('space', $this->noted('reason'));
        $this->assertStringNotContainsString('buildctl build', $this->calls());
        $this->assertNothingChanged();
    }

    public function test_a_change_cut_off_after_the_new_app_took_over_is_finished(): void
    {
        File::put("{$this->docker->home}/breaks-switch", '');

        $this->assertFalse($this->change()->hasSucceeded());
        $this->assertDirectoryExists("{$this->folder}/.update/work/change");

        File::delete("{$this->docker->home}/breaks-switch");

        $run = $this->change('recover');

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertSame($this->newImage(), File::get("{$this->docker->home}/running-app"));
        $this->assertStringNotContainsString('helm rollback', $this->calls());
        $this->assertStringContainsString('journal:keep-extension-tables '.self::VERSION, $this->calls());
        $this->assertFileDoesNotExist("{$this->folder}/.update/extension/reason");
        $this->assertDirectoryDoesNotExist("{$this->folder}/.update/work");
    }

    public function test_a_change_cut_off_before_that_is_put_back(): void
    {
        File::put("{$this->docker->home}/breaks-switch", '');

        $this->change();

        // The mark that says the new version holds was not written yet.
        File::put("{$this->folder}/.installed-extensions", "none\n");

        $this->change('recover');

        $this->assertSame('interrupted', $this->noted('reason'));
        $this->assertNothingChanged();
    }

    public function test_an_uninstall_takes_the_extension_out_first_and_keeps_its_data(): void
    {
        $this->extensionIsInstalled();
        $this->journalHandsOverRemoval('keep');

        $run = $this->change('uninstall-keep '.self::VERSION);

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertSame(self::RUNNING, File::get("{$this->docker->home}/running-app"));
        $this->assertDirectoryDoesNotExist("{$this->folder}/extensions/".self::PACKAGE);
        $this->assertInOrder(['stage=beside', 'stage=update', 'journal:keep-extension-data'], $this->calls());
        $this->assertStringNotContainsString('journal-extension-data', $this->calls());
    }

    public function test_an_uninstall_with_its_data_makes_a_backup_and_deletes_with_the_sign_in_of_the_migrations(): void
    {
        $this->extensionIsInstalled();
        $this->journalHandsOverRemoval('delete');

        File::put("{$this->docker->home}/data-answer", "deleted\n");

        $run = $this->change('uninstall-delete '.self::VERSION);

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertInOrder(['stage=update', 'pg_dump', 'logs journal-extension-data'], $this->calls());

        $container = File::json("{$this->docker->home}/applied")['spec']['containers'][0];

        $this->assertSame(self::RUNNING, $container['image']);
        $this->assertStringContainsString('journal:delete-extension-data '.self::VERSION, $container['command'][2]);
        $this->assertContains(['name' => 'JOURNAL_EXTENSIONS_OFF', 'value' => 'all'], $container['env']);
        $this->assertContains('journal-migrator', array_column(array_column(array_column($container['env'], 'valueFrom'), 'secretKeyRef'), 'name'));
    }

    public function test_data_that_could_not_be_deleted_is_kept_and_reported(): void
    {
        $this->extensionIsInstalled();
        $this->journalHandsOverRemoval('delete');

        File::put("{$this->docker->home}/data-answer", "kept\n");

        $this->assertFalse($this->change('uninstall-delete '.self::VERSION)->hasSucceeded());
        $this->assertSame('delete', $this->noted('reason'));
        $this->assertSame(self::RUNNING, File::get("{$this->docker->home}/running-app"));
    }

    public function test_a_cluster_with_a_registry_refuses_before_it_asks_the_journal_anything(): void
    {
        File::append("{$this->folder}/.env", "JOURNAL_IMAGE_REGISTRY=registry.example.com/journal\n");

        $run = $this->change();

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('unsupported', $this->noted('reason'));
        $this->assertStringNotContainsString('journal:extension-files', $this->calls());
        $this->assertNothingChanged();
    }

    /**
     * Runs update.sh as the updater does for an install.
     */
    private function change(string $change = 'install '.self::VERSION): ShellRun
    {
        return $this->docker->run("{$this->folder}/update.sh", [
            'JOURNAL_EXTENSION_CHANGE' => $change,
            'JOURNAL_EXTENSION_BEAT' => '0.05',
            'JOURNAL_BUILD_STORE' => "{$this->docker->home}/store",
            'JOURNAL_CONTROL_GROUPS' => "{$this->docker->home}/groups",
            'JOURNAL_K3S_DATA' => $this->docker->home,
            'JOURNAL_MEMORY_FACTS' => "{$this->docker->home}/memory",
            'RUNNING' => self::RUNNING,
            'MIGRATION' => self::MIGRATION,
        ]);
    }

    /**
     * Has the machine say that this much memory is free, in gigabytes.
     */
    private function memoryHolds(int $free): void
    {
        $kilobytes = $free * 1048576;

        File::put("{$this->docker->home}/memory", "MemTotal: 16000000 kB\nMemAvailable: {$kilobytes} kB\nSwapTotal: 0 kB\n");
    }

    /**
     * Has df give a disk of this size with this much free, in gigabytes.
     */
    private function diskHolds(int $size, int $free): void
    {
        $line = implode(' ', ['/dev/disk', $size * 1048576, ($size - $free) * 1048576, $free * 1048576, ($size - $free).'%', '/']);

        $this->docker->addExecutable('df', "#!/bin/sh\necho head\necho '{$line}'\n");
    }

    /**
     * Puts the extension in place as an install leaves it.
     */
    private function extensionIsInstalled(): void
    {
        File::ensureDirectoryExists("{$this->folder}/extensions/".self::PACKAGE);
        File::put("{$this->folder}/extensions/".self::PACKAGE.'/composer.json', '{"name": "'.self::PACKAGE.'"}');
        File::put("{$this->folder}/extensions/installed.json", '{"extensions":[{"package":"'.self::PACKAGE.'"}]}');
        File::put("{$this->docker->home}/running-app", $this->newImage());
    }

    /**
     * Has the journal say what the yes to an uninstall was to.
     */
    private function journalHandsOverRemoval(string $data): void
    {
        File::put("{$this->docker->home}/removal", implode("\n", [
            "@package\t".self::PACKAGE,
            "@key\tbox-labels",
            "@data\t{$data}",
            "@backup\tyes",
            '',
        ]));
    }

    /**
     * The image with the extension, as its list names it.
     */
    private function newImage(): string
    {
        $list = File::get("{$this->folder}/extensions/installed.json");

        return self::RUNNING.'-'.substr(hash('sha256', $list), 0, 12);
    }

    /**
     * The journal is as it was: no extension, the app of before and no lock.
     */
    private function assertNothingChanged(): void
    {
        $this->assertSame([], File::allFiles("{$this->folder}/extensions"));
        $this->assertSame(self::RUNNING, File::get("{$this->docker->home}/running-app"));
        $this->assertSame('yes', $this->noted('back'));
        $this->assertDirectoryDoesNotExist("{$this->folder}/.update/lock");
        $this->assertDirectoryDoesNotExist("{$this->folder}/.update/work");
    }

    /**
     * @param  list<string>  $steps
     * @param  string  $calls
     */
    private function assertInOrder(array $steps, string $calls): void
    {
        $from = 0;

        foreach ($steps as $step) {
            $found = strpos($calls, $step, $from);

            $this->assertNotFalse($found, "{$step} does not come next in:\n{$calls}");

            $from = $found;
        }
    }

    /**
     * What the script noted for the updater under the name.
     */
    private function noted(string $name): string
    {
        return trim(File::get("{$this->folder}/.update/extension/{$name}"));
    }

    /**
     * What kubectl, helm, k3s and BuildKit were asked, a line each.
     */
    private function calls(): string
    {
        return File::get("{$this->docker->home}/calls");
    }

    /**
     * Puts a BuildKit that builds nothing where the build looks for the one it downloaded before.
     */
    private function provideBuildKit(): void
    {
        $tools = "{$this->docker->home}/store/buildkit-v0.35.2/bin";

        File::ensureDirectoryExists($tools);
        File::put("{$tools}/buildkitd", "#!/bin/sh\nexec sleep 30\n");
        File::put("{$tools}/buildctl", <<<'SH'
            #!/bin/sh
            [ "$3" = build ] || exit 0
            [ ! -f "$HOME/on-build" ] || . "$HOME/on-build"
            for word in "$@"; do
                case $word in type=docker,name=*) word=${word#type=docker,}; echo "buildctl build ${word%%,*}" >> "$HOME/calls" ;; esac
            done
            SH);

        File::chmod("{$tools}/buildkitd", 0755);
        File::chmod("{$tools}/buildctl", 0755);
    }

    /**
     * Has the journal print a small extension as journal:extension-files does.
     */
    private function journalHandsOver(): void
    {
        $files = [
            'composer.json' => '{"name": "'.self::PACKAGE.'"}',
            'src/BoxLabelsDomain.php' => "<?php\n",
            'database/migrations/'.self::MIGRATION.'.php' => "<?php\n",
        ];

        $lines = [
            "@package\t".self::PACKAGE,
            "@key\tbox-labels",
            "@domains\tDomain\\BoxLabels\\BoxLabelsDomain",
            "@commit\t".str_repeat('9f2c', 10),
            "@digest\t".ExtensionFiles::digestOf($files),
        ];

        foreach ($files as $path => $contents) {
            $lines[] = "{$path}\t".base64_encode($contents);
        }

        File::put("{$this->docker->home}/handed-over", implode("\n", $lines)."\n");
    }
}
