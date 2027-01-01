<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/cluster-update.sh')]
final class ClusterUpdateScriptTest extends EngineTestCase
{
    use PublishesPrograms;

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
            *'logs journal-migration-check') cat "$HOME/migration-check" 2> /dev/null ;;
            *'logs journal-agent-images') cat "$HOME/agent-images" 2> /dev/null || echo agent-images-exit=0 ;;
            *' apply -f -') cat >> "$HOME/applied" ;;
            *' exec postgres-0 '*'select 1') [ ! -f "$HOME/database-hangs" ] ;;
            *' create --dry-run=client --output name '*) cat ;;
            *'delete pod postgres-0'*) [ -f "$HOME/database-stays-away" ] || rm -f "$HOME/database-hangs" ;;
            *' exec postgres-0 '*) echo 'a dump of the database' ;;
            *' exec -i postgres-0 '*'select migration from migrations') cat "$HOME/migrations" 2> /dev/null ;;
            *' exec -i postgres-0 '*) cat > "$HOME/restored.sql" ;;
            *'get pods --field-selector=status.phase=Pending '*)
                [ ! -f "$HOME/disk-pending" ] || printf 'postgres-0\t postgres\t%s\n' \
                    '1 node(s) had untolerated taint(s) {node.kubernetes.io/disk-pressure: }.' ;;
            *'get pods -o json')
                [ ! -f "$HOME/no-room" ] || echo '{"items":[{"metadata":{"name":"postgres-0"},"status":{"phase":"Pending",
                    "conditions":[{"type":"PodScheduled","status":"False","lastTransitionTime":"2026-01-01T00:00:00Z",
                    "message":"0/1 nodes are available: 1 Insufficient memory."}]}}]}' ;;
            *'get pods -l journal-role in (postgres,redis) '*)
                [ ! -f "$HOME/no-room" ] || printf 'postgres-0=\nredis-0=true\n' ;;
            *'get pods -l journal-role=app,journal-release='*) echo journal-app-ready ;;
            *'get pods --field-selector status.phase=Running -o json')
                if [ -f "$HOME/memory" ]; then
                    echo '{"items":[{"metadata":{"name":"journal-0","labels":{"journal-role":"journal"}},"status":{"containerStatuses":[{"name":"background","ready":true,"containerID":"containerd://abcd1234"}]}}]}'
                fi ;;
            *' exec journal-0 -c background -- cat /sys/fs/cgroup/memory.current '*)
                printf '%s\n' 498073600 508559360 536870912 ;;
            *' exec -i deployment/app -c app -- sh -c '*service-memory.json*)
                cat > "$HOME/service-memory.json" ;;
            *' exec deployment/web -c web -- test '*) [ ! -f "$HOME/old-door" ] ;;
            *'get deployments web reverb -o json')
                printf '%s\n' '{"items":[' \
                    '{"metadata":{"name":"web"},"spec":{"template":{"spec":{"containers":[' \
                    '{"name":"web","image":"journal/web:1111111111111111111111111111111111111111"}]}}}},' \
                    '{"metadata":{"name":"reverb"},"spec":{"template":{"spec":{"containers":[' \
                    '{"name":"reverb","image":"journal/app:1111111111111111111111111111111111111111"}]}}}}]}' ;;
            *' exec deployment/app '*'about --only=environment --json')
                if [ -f "$HOME/held" ]; then
                    echo '{"environment":{"maintenance_mode":true}}'
                else
                    echo '{"environment":{"maintenance_mode":false}}'
                fi ;;
            *' exec deployment/app '*'php artisan up') rm -f "$HOME/held" ;;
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
            get)
                echo deployment.apps/app
                case "$*" in
                    *'--revision 7'*) printf '%s\n' networkpolicy.networking.k8s.io/tunnel-out statefulset.apps/postgres ;;
                esac
                exit 0 ;;
            history)
                [ ! -f "$HOME/failed-before" ] ||
                    echo '[{"revision":5,"status":"superseded"},{"revision":6,"status":"deployed"},{"revision":7,"status":"failed"}]'
                exit 0 ;;
        esac
        echo "helm $*" >> "$HOME/calls"
        case "$*" in
            *'stage=update --set holdRuntime=true'*) ;;
            *'stage=update'*) [ ! -f "$HOME/breaks-after-switch" ] || exit 1 ;;
        esac
        while [ $# -gt 0 ]; do
            if [ "$1" = --values ]; then cp "$2" "$HOME/chart-values.json"; fi
            [ "$1" != stage=beside ] || cp "$HOME/later-migrations" "$HOME/migrations" 2> /dev/null
            if [ "$1" = stage=beside ] && [ -f "$HOME/breaks" ]; then exit 1; fi
            if [ "$1" = stage=beside ] && [ -f "$HOME/no-room" ]; then sleep 60; fi
            shift
        done
        SH;

    private RecordedDocker $docker;

    private string $folder;

    private string $commit;

    private ReleaseRepository $repository;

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
        $this->diskHolds(100, 50);

        $this->repository = new ReleaseRepository($this->docker->home);

        $this->commit = $this->repository->addProjectFiles([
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
            "JOURNAL_REPOSITORY={$this->repository->address()}",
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
        $this->assertSame('journal/web:'.self::INSTALLED, $values['images']['web']);
        $this->assertSame('journal/app:'.self::INSTALLED, $values['images']['reverb']);

        $calls = $this->calls();

        $this->assertStringContainsString('stage=beside', $calls);

        $beside = strpos($calls, 'stage=beside');
        $secrets = strpos($calls, 'get secret journal-connections');

        $this->assertIsInt($secrets);
        $this->assertGreaterThan($secrets, $beside);

        $ready = strpos($calls, 'php artisan about --only=environment --json');
        $switch = strpos($calls, 'stage=update --set holdRuntime=true');
        $route = strpos($calls, 'endpointslices -l kubernetes.io/service-name=app');
        $released = strpos($calls, 'exec deployment/app -c app -- php artisan up');
        $runtime = strrpos($calls, 'stage=update');

        $this->assertGreaterThan($beside, $ready);
        $this->assertGreaterThan($ready, $switch);
        $this->assertGreaterThan($switch, $route);
        $this->assertGreaterThan($route, $runtime);
        $this->assertGreaterThan($runtime, $released);
        $this->assertStringNotContainsString('php artisan down', $calls);
        $this->assertStringNotContainsString('php artisan journal:hand-over', $calls);
        $this->assertStringNotContainsString('helm rollback', $calls);
        $this->assertStringNotContainsString('image rm journal/web:'.self::INSTALLED, $calls);
    }

    public function test_a_front_door_that_lacks_a_page_of_the_release_gets_the_new_image(): void
    {
        $dockerfile = "FROM caddy\nCOPY page.html /srv/artifact-view/artifact-view.html\n";

        File::ensureDirectoryExists("{$this->folder}/.docker/web");
        File::put("{$this->folder}/.docker/web/Dockerfile", $dockerfile);
        File::put("{$this->docker->home}/old-door", '');

        $this->commit = $this->repository->write('.docker/web/Dockerfile', $dockerfile)->publish();

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        $values = File::json("{$this->docker->home}/chart-values.json");

        $this->assertNotSame('journal/web:'.self::INSTALLED, $values['images']['web'] ?? '');
        $this->assertStringContainsString(
            'exec deployment/web -c web -- test -f /srv/artifact-view/artifact-view.html',
            $this->calls(),
        );
    }

    public function test_play_at_the_journals_own_domain_stops_the_update_before_the_cluster_is_touched(): void
    {
        File::append("{$this->folder}/.env", "JOURNAL_PLAY_DOMAIN=Journal.Example.com\n");

        $run = $this->docker->run("{$this->folder}/update.sh");

        $texts = File::get(dirname(__DIR__, 2).'/resources/terminal/texts.tsv');

        preg_match("/^install\.play_domain\t(.*)$/m", $texts, $refusal);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($refusal[1], $run->errorOutput);
        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
    }

    public function test_a_failure_after_the_service_switch_recovers_the_new_release(): void
    {
        $failure = "{$this->docker->home}/breaks-after-switch";

        File::put($failure, '');
        File::put("{$this->docker->home}/held", '');

        $failed = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($failed->hasSucceeded());
        $this->assertSame($this->commit, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertStringNotContainsString('helm rollback', $this->calls());
        $this->assertFileExists("{$this->docker->home}/held");

        File::delete($failure);

        $resumed = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($resumed->hasSucceeded(), $resumed->errorOutput);
        $this->assertStringNotContainsString('helm rollback', $this->calls());
        $this->assertSame(1, substr_count($this->calls(), 'stage=beside'));
        $this->assertFileDoesNotExist("{$this->docker->home}/held");

        $calls = $this->calls();
        $route = strrpos($calls, 'endpointslices -l kubernetes.io/service-name=app');
        $handover = strrpos($calls, 'php artisan journal:hand-over');
        $runtime = strrpos($calls, 'stage=update');
        $released = strrpos($calls, 'exec deployment/app -c app -- php artisan up');

        $this->assertGreaterThan($route, $handover);
        $this->assertGreaterThan($handover, $runtime);
        $this->assertGreaterThan($runtime, $released);
    }

    public function test_a_service_over_its_memory_threshold_leaves_the_new_cluster_release_running(): void
    {
        File::put("{$this->docker->home}/memory", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame($this->commit, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertStringNotContainsString('helm rollback', $this->calls());

        $report = File::json("{$this->docker->home}/service-memory.json");

        $this->assertSame('background', $report['overLimit'][0]['service']);
        $this->assertSame(498073600, $report['overLimit'][0]['idleBytes']);
        $this->assertSame(536870912, $report['overLimit'][0]['limitBytes']);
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

        $run = $this->docker->run("{$this->folder}/update.sh", ['JOURNAL_ANSWER_RETRY_SECONDS' => '0']);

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
                "journal/tunnel:{$this->commit}",
                "journal/artifact-viewer:{$this->commit}",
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
        $this->assertStringNotContainsString('php artisan up', $this->calls());
    }

    public function test_what_a_failed_release_left_out_goes_before_helm_goes_back_but_never_what_keeps_data(): void
    {
        File::put("{$this->docker->home}/breaks", '');

        $this->docker->run("{$this->folder}/update.sh");

        $calls = $this->calls();
        $removal = 'delete networkpolicy.networking.k8s.io/tunnel-out --ignore-not-found';

        $this->assertStringContainsString($removal, $calls);
        $this->assertLessThan(strpos($calls, 'helm rollback journal 7'), strpos($calls, $removal));
        $this->assertStringNotContainsString('delete statefulset', $calls);
        $this->assertStringNotContainsString('delete deployment', $calls);
    }

    public function test_a_release_without_room_ends_its_wait_and_frees_the_database_before_it_goes_back(): void
    {
        File::put("{$this->docker->home}/no-room", '');

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();
        $removal = 'delete pod postgres-0 --force --grace-period=0';

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($removal, $calls);
        $this->assertStringNotContainsString('delete pod redis-0', $calls);
        $this->assertGreaterThan(strpos($calls, $removal), strpos($calls, 'helm rollback journal 7'));
    }

    public function test_an_update_after_one_that_never_started_puts_the_release_before_that_back_first(): void
    {
        File::put("{$this->docker->home}/failed-before", '');
        File::put("{$this->folder}/resources/terminal/texts.tsv", '');

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();
        $rollback = 'helm rollback journal 6 --namespace agent-journal';

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString($rollback, $calls);
        $this->assertLessThan(strpos($calls, 'stage=beside'), strpos($calls, $rollback));
        $this->assertStringNotContainsString('update.putting_back', $run->output);
    }

    public function test_a_release_that_changed_tables_and_does_not_start_gives_back_the_database_too(): void
    {
        $this->publishMigration();

        File::put("{$this->docker->home}/breaks", '');

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('a dump of the database', $this->restored());
        $this->assertStringContainsString('DROP SCHEMA public CASCADE', $this->restored());

        $steps = [
            'php artisan down',
            'pg_dump',
            'stage=beside',
            'helm rollback journal 7',
            'psql -X -v ON_ERROR_STOP=1 -U postgres -d journal -q -1',
            'php artisan up',
        ];

        $places = array_map(static fn (string $step): int => (int) strpos($calls, $step), $steps);
        $inOrder = $places;

        sort($inOrder);

        $this->assertNotContains(0, $places);
        $this->assertSame($inOrder, $places);
    }

    #[TestWith([null], 'the pod gives no answer')]
    #[TestWith(['held'], 'the new release says no')]
    public function test_tables_the_installed_release_cannot_go_on_beside_change_while_requests_are_held(
        string|null $answer,
    ): void {
        $this->publishMigration();

        if ($answer !== null) {
            File::put("{$this->docker->home}/migration-check", "{$answer}\n");
        }

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertLessThan(strpos($calls, 'pg_dump'), strpos($calls, 'php artisan down'));
        $this->assertLessThan(strpos($calls, 'php artisan down'), strpos($calls, 'logs journal-agent-images'));

        $applied = File::get("{$this->docker->home}/applied");

        $this->assertStringContainsString('"journal-images": "making"', $applied);
        $this->assertStringContainsString('"kind": "NetworkPolicy"', $applied);
    }

    public function test_agent_images_that_cannot_be_made_hold_no_request_and_leave_the_release(): void
    {
        $this->publishMigration();

        File::put("{$this->docker->home}/agent-images", "The agent image could not be made.\nagent-images-exit=4\n");

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringNotContainsString('php artisan down', $this->calls());
        $this->assertStringNotContainsString('stage=beside', $this->calls());
    }

    public function test_tables_the_installed_release_can_go_on_beside_change_without_holding_a_request(): void
    {
        $this->publishMigration();

        File::put("{$this->docker->home}/migration-check", "beside\n");

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringNotContainsString('php artisan down', $this->calls());
        $this->assertStringContainsString('pg_dump', $this->calls());

        $pod = File::json("{$this->docker->home}/applied");

        $this->assertSame('migrate', $pod['metadata']['labels']['journal-role']);
        $this->assertSame("docker.io/journal/app:{$this->commit}", $pod['spec']['containers'][0]['image']);
        $this->assertSame('Never', $pod['spec']['containers'][0]['imagePullPolicy']);
        $this->assertSame('Unconfined', $pod['spec']['securityContext']['appArmorProfile']['type']);
    }

    #[TestWith(['print_migrator_pod journal-migration-check app', ' "php artisan ask"'], 'asks about the tables')]
    #[TestWith(['print_images_pod journal-agent-images app', ''], 'makes the agent images')]
    public function test_a_pod_of_the_update_asks_nothing_before_the_cluster_opened_its_network(
        string $printer,
        string $code,
    ): void {
        $place = $this->docker->home;

        File::ensureDirectoryExists("{$place}/pod");
        File::put("{$place}/values.json", '{}');
        File::put("{$place}/pod/sleep", "#!/bin/sh\n");
        File::put("{$place}/pod/php", <<<'SH'
            #!/bin/sh
            printf '%s\n' "$1" >> "$ASKED"
            [ "$1" != -r ] || [ "$(grep -c -e -r "$ASKED")" -gt 2 ]
            SH);
        File::chmod("{$place}/pod/sleep", 0o755);
        File::chmod("{$place}/pod/php", 0o755);

        $library = base_path('scripts/lib/cluster-update.sh');
        $printed = Process::run(['sh', '-c', ". {$library}; {$printer} {$place}/values.json{$code}"])->throw()->output();
        $shown = json_decode($printed, true, flags: JSON_THROW_ON_ERROR);
        $pod = collect($shown['items'] ?? [$shown])->firstWhere('kind', 'Pod');

        Process::env(['PATH' => "{$place}/pod:".getenv('PATH'), 'ASKED' => "{$place}/asked"])
            ->run($pod['spec']['containers'][0]['command'])
            ->throw();

        $this->assertSame(['-r', '-r', '-r', 'artisan'], File::lines("{$place}/asked")->filter()->values()->all());
    }

    public function test_a_release_that_changed_tables_beside_and_does_not_start_never_puts_the_backup_back(): void
    {
        $this->publishMigration();

        File::put("{$this->docker->home}/migration-check", "beside\n");
        File::put("{$this->docker->home}/breaks", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('helm rollback journal 7', $this->calls());
        $this->assertStringContainsString("{$this->folder}/backups", $run->errorOutput.$run->output);
        $this->assertFileDoesNotExist("{$this->docker->home}/restored.sql");

        File::delete("{$this->docker->home}/breaks");

        $next = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($next->hasSucceeded(), $next->errorOutput);
        $this->assertFileDoesNotExist("{$this->docker->home}/restored.sql");
    }

    public function test_later_tables_nobody_noted_as_changed_while_held_keep_what_the_database_holds(): void
    {
        $this->publishMigration();

        File::copy("{$this->docker->home}/later-migrations", "{$this->docker->home}/migrations");
        File::ensureDirectoryExists("{$this->folder}/backups");
        File::put("{$this->folder}/backups/20270101-000000-".self::INSTALLED.'.sql', 'what it held before');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('20270101-000000-', $run->errorOutput);
        $this->assertFileDoesNotExist("{$this->docker->home}/restored.sql");
    }

    public function test_a_database_an_update_left_with_later_tables_goes_back_before_the_next_one(): void
    {
        $this->publishMigration();

        File::ensureDirectoryExists("{$this->folder}/.update");
        File::put("{$this->folder}/.update/held-migrations", "2099_01_01_000000_change_a_table\n");

        File::copy("{$this->docker->home}/later-migrations", "{$this->docker->home}/migrations");
        File::ensureDirectoryExists("{$this->folder}/backups");
        File::put("{$this->folder}/backups/20270101-000000-".self::INSTALLED.'.sql', 'what it held before');

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('what it held before', $this->restored());
        $this->assertStringNotContainsString('helm rollback', $calls);
        $this->assertGreaterThan(strpos($calls, '-q -1'), strpos($calls, 'rollout restart deployment/connections'));
        $this->assertLessThan(strpos($calls, 'pg_dump'), strpos($calls, '-q -1'));
    }

    public function test_an_update_builds_the_app_with_the_installed_extensions_and_keeps_them(): void
    {
        $list = '{"extensions":[{"package":"acme/box-labels"}]}';

        File::ensureDirectoryExists("{$this->folder}/extensions/acme/box-labels");
        File::put("{$this->folder}/extensions/installed.json", $list);
        File::put("{$this->folder}/extensions/acme/box-labels/composer.json", '{}');

        $this->docker->addExecutable('k3s', <<<'SH'
            #!/bin/sh
            echo "k3s $*" >> "$HOME/calls"
            [ "$3" != import ] || find "$HOME/journal/.update/work/candidate/extensions" -name composer.json >> "$HOME/carried"
            cat > /dev/null
            SH);

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $mark = substr(hash('sha256', $list), 0, 12);
        $values = File::json("{$this->docker->home}/chart-values.json");

        $this->assertStringContainsString('acme/box-labels/composer.json', File::get("{$this->docker->home}/carried"));
        $this->assertSame("docker.io/journal/app:{$this->commit}-{$mark}", $values['images']['app']);
        $this->assertSame("{$this->commit}-{$mark}", $values['release']);
        $this->assertSame("docker.io/journal/hooks:{$this->commit}", $values['images']['hooks']);
        $this->assertSame($list, File::get("{$this->folder}/extensions/installed.json"));

        $calls = implode("\n", $this->docker->calls());

        $this->assertStringContainsString("-t docker.io/journal/app:{$this->commit}-{$mark}", $calls);
        $this->assertStringContainsString('hostUpdater":true', str_replace(' ', '', (string) json_encode($values)));
    }

    public function test_an_update_that_was_cut_off_before_it_changed_anything_lets_requests_in_again(): void
    {
        File::ensureDirectoryExists("{$this->folder}/.update/work");

        File::put("{$this->folder}/.update/work/held", '');

        $run = $this->docker->run("{$this->folder}/update.sh");
        $calls = $this->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertLessThan(strpos($calls, 'pg_dump'), strpos($calls, 'journal-0 -c app -- php artisan up'));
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

    #[TestWith([true], 'built from the release')]
    #[TestWith([false], 'built from other files')]
    public function test_the_cluster_takes_only_programs_that_were_built_from_the_release(bool $isTheRelease): void
    {
        $digest = $this->publishPrograms($this->repository, $this->docker->home);
        $commit = $this->repository->publish();
        $image = "docker.io/journal/hooks:{$commit}";
        $says = $isTheRelease ? $digest : str_repeat('0', 64);

        $this->docker->respond($this->questionToHooksImage($image), "hooks {$says}\n");
        $this->docker->respond(
            $this->questionToImage("docker.io/journal/artifact-viewer:{$commit}", 'artifact-viewer'),
        );

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertSame($isTheRelease, $run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertSame($isTheRelease ? $commit : self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertSame($isTheRelease, str_contains($this->calls(), 'stage=beside'));
        $this->assertSame(! $isTheRelease, in_array("image rm {$image}", $this->docker->calls(), true));
    }

    public function test_a_journal_that_cannot_say_what_runs_stops_the_update_before_anything_is_built(): void
    {
        $this->docker->addExecutable('kubectl', str_replace(
            "*' exec -i journal-0 '*'php artisan'*) ;;",
            "*' exec -i journal-0 '*'php artisan'*) echo 'could not translate host name'; exit 1 ;;",
            self::KUBECTL,
        ));

        $run = $this->docker->run("{$this->folder}/update.sh", ['JOURNAL_ANSWER_RETRY_SECONDS' => '0']);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringNotContainsString('docker build', $this->calls());
        $this->assertStringNotContainsString('build -f', implode("\n", $this->docker->calls()));
    }

    public function test_a_kubectl_that_uses_another_cluster_now_changes_nothing(): void
    {
        $this->docker->addExecutable('kubectl', str_replace('k3s-here', 'work', self::KUBECTL));

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringNotContainsString('helm ', $this->calls());
    }

    public function test_an_update_the_disk_of_k3s_has_no_room_for_is_refused_before_it_builds(): void
    {
        $this->diskHolds(100, 12);

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('Only 12 GB free, the update needs 13 GB.', $run->errorOutput);
        $this->assertSame([], preg_grep('/^(build|save) /', $this->docker->calls()) ?: []);
        $this->assertNothingChanged();
    }

    public function test_a_build_that_fills_the_disk_of_k3s_is_ended_before_the_cluster_ends_pods(): void
    {
        $this->diskHolds(100, 50);
        $this->docker->addExecutable('df', <<<'SH'
            #!/bin/sh
            free=52428800
            [ ! -f "$HOME/building" ] || free=9437184
            echo head
            echo "/dev/disk 104857600 1 $free 9% /"
            SH);
        mkdir("{$this->docker->home}/recorded");
        rename("{$this->docker->home}/bin/docker", "{$this->docker->home}/recorded/docker");
        $this->docker->addExecutable('docker', <<<'SH'
            #!/bin/sh
            [ "$1" != build ] || { : > "$HOME/building"; exec sleep 30; }
            exec "$HOME/recorded/docker" "$@"
            SH);

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('Only 9 GB free, the update needs 13 GB.', $run->errorOutput);
        $this->assertSame([], preg_grep('/^save /', $this->docker->calls()) ?: []);
        $this->assertNothingChanged();
    }

    public function test_a_pod_that_waits_for_a_full_disk_is_named_rather_than_the_database(): void
    {
        File::put("{$this->docker->home}/disk-pending", '');
        File::put("{$this->docker->home}/database-hangs", '');

        $run = $this->docker->run("{$this->folder}/update.sh");

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('The disk is full: postgres-0 waits for room.', $run->errorOutput);
        $this->assertStringNotContainsString('The database does not respond', $run->output.$run->errorOutput);
        $this->assertStringNotContainsString('delete pod postgres-0', $this->calls());
        $this->assertNothingChanged();
    }

    /**
     * Has df give a disk of this size with this much free, in gigabytes.
     */
    private function diskHolds(int $size, int $free): void
    {
        $used = $size - $free;
        $line = implode(' ', ['/dev/disk', $size * 1048576, $used * 1048576, $free * 1048576, "{$used}%", '/']);

        $this->docker->addExecutable('df', "#!/bin/sh\necho head\necho '{$line}'\n");
    }

    /**
     * The installed release is the one that runs still, and nothing was given to the cluster.
     */
    private function assertNothingChanged(): void
    {
        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertStringNotContainsString('helm ', $this->calls());
        $this->assertDirectoryDoesNotExist("{$this->folder}/.update/lock");
    }

    /**
     * Publishes a release with a migration of its own, which the database has once that release starts.
     */
    private function publishMigration(): void
    {
        $name = '2099_01_01_000000_change_a_table';

        $this->commit = $this->repository->write("database/migrations/{$name}.php", "<?php\n")->publish();

        File::put("{$this->docker->home}/migrations", "2026_01_01_000000_make_a_table\n");
        File::put("{$this->docker->home}/later-migrations", "2026_01_01_000000_make_a_table\n{$name}\n");
    }

    /**
     * What the database was filled with again.
     */
    private function restored(): string
    {
        return File::get("{$this->docker->home}/restored.sql");
    }

    /**
     * What kubectl, helm and k3s were asked, a line each.
     */
    private function calls(): string
    {
        return File::get("{$this->docker->home}/calls");
    }
}
