<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The one-line installer's cluster install, run for real as a shell script against docker, kubectl, helm and k3s that
 * answer from a recording of an install on k3s, with the branch's tarball served from a local folder.
 */
#[TestSubject('installer/lib/cluster.sh')]
final class ClusterInstallScriptTest extends EngineTestCase
{
    /**
     * The address the recorded cluster's node answers on, with the journal's node port.
     */
    private const string NODE_ADDRESS = 'http://198.51.100.20:30700';

    /**
     * A helm 3 that installs nothing and keeps the values file it is given in the home folder, for the test to read.
     */
    private const string VALUES_KEEPING_HELM = <<<'SH'
        #!/bin/sh
        if [ "$1" = version ]; then echo v3.19.0; exit 0; fi
        while [ $# -gt 0 ]; do
            if [ "$1" = --values ]; then cp "$2" "$HOME/chart-values.json"; fi
            shift
        done
        SH;

    /**
     * A helm 3 whose every install fails, as when a stage's pods never get ready.
     */
    private const string FAILING_HELM = <<<'SH'
        #!/bin/sh
        if [ "$1" = version ]; then echo v3.19.0; exit 0; fi
        exit 1
        SH;

    /**
     * A helm 3 whose install waits for pods that never get ready.
     */
    private const string WAITING_HELM = <<<'SH'
        #!/bin/sh
        if [ "$1" = version ]; then echo v3.19.0; exit 0; fi
        sleep 60
        SH;

    private RecordedDocker|null $docker = null;

    private ReleaseRepository|null $repository = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_a_cluster_install_builds_the_images_of_its_commit_loads_them_and_starts_the_three_stages_in_order(): void
    {
        $docker = $this->localCluster();
        $commit = $this->publishRelease($docker);

        $run = $this->install($docker);
        $calls = $docker->calls();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        $this->assertContains(
            "save journal/app:$commit journal/credentials:$commit journal/web:$commit journal/hooks:$commit"
                ." journal/tunnel:$commit journal/artifact-viewer:$commit",
            $this->withoutRegistry($calls),
        );

        $this->assertContains('k3s ctr images import -', $calls);
        $this->assertCount(6, preg_grep('/^k3s ctr images label .+ io\.cri-containerd\.pinned=pinned$/', $calls) ?: []);
        $this->assertContains('k3s kubectl config view --raw', $calls);
        $this->assertLessThan($this->stageAt($calls, 'schema'), $this->stageAt($calls, 'data'));
        $this->assertLessThan($this->stageAt($calls, 'serve'), $this->stageAt($calls, 'schema'));
        $this->assertStringContainsString(self::NODE_ADDRESS.'/setup/open/ab12cd34ef56ab78', $run->output);
    }

    public function test_a_k3s_on_a_machine_without_docker_gets_its_images_from_buildkit(): void
    {
        $docker = $this->localCluster();
        $world = WorldWithoutDocker::of($docker);
        $commit = $this->publishRelease($docker);

        $run = $this->install($docker, $world->settings());

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($this->imagesOf($commit), $world->images());
        $this->assertTrue($world->isTidy());
        $this->assertStringContainsString(self::NODE_ADDRESS.'/setup/open/ab12cd34ef56ab78', $run->output);
    }

    public function test_a_k3s_that_restarts_as_it_is_given_an_image_gets_it_once_it_is_back(): void
    {
        $docker = $this->localCluster();
        $world = WorldWithoutDocker::of($docker);
        $commit = $this->publishRelease($docker);

        $world->restartK3s(5);

        $run = $this->install($docker, $world->settings());

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame($this->imagesOf($commit), $world->images());
    }

    public function test_a_first_install_the_disk_of_k3s_has_no_room_for_is_refused_before_it_builds(): void
    {
        $docker = $this->localCluster();
        $this->publishRelease($docker);
        $docker->addExecutable('df', "#!/bin/sh\necho head\necho '/dev/disk 104857600 92274688 12582912 88% /'\n");

        $run = $this->install($docker);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('Only 12 GB free, the install needs 13 GB.', $run->errorOutput);
        $this->assertSame([], $this->builds($docker->calls()));
    }

    public function test_a_k3s_that_stays_away_ends_the_install(): void
    {
        $docker = $this->localCluster();
        $world = WorldWithoutDocker::of($docker);

        $this->publishRelease($docker);

        $world->restartK3s(1_000);

        $run = $this->install($docker, $world->settings());

        $this->assertFalse($run->hasSucceeded());
        $this->assertTrue($world->isTidy());
    }

    public function test_the_screens_offer_the_k3s_of_a_machine_without_docker_and_ask_for_docker_only_when_it_is_not_chosen(): void
    {
        $docker = $this->localCluster();

        WorldWithoutDocker::of($docker);

        $this->assertSame("place\nlocation", $this->screensOf($docker, 'cluster'));
        $this->assertSame("place\ndocker\nchecks\nlocation", $this->screensOf($docker, 'server'));

        $docker->removeTool('k3s');

        $this->assertSame("docker\nchecks\nplace\nlocation", $this->screensOf($docker, 'server'));
    }

    public function test_an_address_given_is_where_the_journal_is_opened_such_as_through_a_tunnel(): void
    {
        $docker = $this->localCluster();

        $this->publishRelease($docker);

        $run = $this->install($docker, ['JOURNAL_ADDRESS' => 'http://localhost:30700/']);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('http://localhost:30700/setup', $run->output);
        $this->assertStringNotContainsString(self::NODE_ADDRESS, $run->output);
    }

    public function test_an_apparmor_profile_given_reaches_the_chart_for_every_pod(): void
    {
        $docker = $this->localCluster();

        $docker->addExecutable('helm', self::VALUES_KEEPING_HELM);

        $this->publishRelease($docker);

        $run = $this->install($docker, ['JOURNAL_APPARMOR' => 'Unconfined']);
        $values = json_decode((string) file_get_contents($docker->home.'/chart-values.json'), true);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame('Unconfined', $values['appArmor'] ?? null);
    }

    #[TestWith([[], 'Never'])]
    #[TestWith([['JOURNAL_IMAGE_REGISTRY' => 'registry.example/journal'], 'IfNotPresent'])]
    public function test_the_journals_images_are_fetched_only_from_a_registry_that_was_named(
        array $settings,
        string $policy,
    ): void {
        $docker = $this->localCluster();

        $docker->addExecutable('helm', self::VALUES_KEEPING_HELM);
        $docker->respond(['push', '@ANY@']);

        $this->publishRelease($docker);

        $run = $this->install($docker, $settings);
        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $values = json_decode((string) file_get_contents($docker->home.'/chart-values.json'), true);
        $checks = preg_grep('/ run journal-signal-check /', $docker->calls());

        $this->assertSame($policy, $values['pullPolicy']);
        $this->assertNotSame([], $checks);
        $this->assertStringContainsString("--image-pull-policy={$policy}", implode("\n", $checks));
    }

    public function test_a_node_that_refuses_signals_in_a_container_gets_pods_without_its_profile(): void
    {
        $values = $this->valuesWith(['-n agent-journal logs journal-signal-check' => 'refused']);

        $this->assertSame('Unconfined', $values['appArmor'] ?? null);
    }

    public function test_a_node_whose_signals_were_not_seen_to_pass_gets_pods_without_its_profile(): void
    {
        $values = $this->valuesWith(['-n agent-journal logs journal-signal-check' => '']);

        $this->assertSame('Unconfined', $values['appArmor'] ?? null);
    }

    public function test_a_node_that_passes_signals_keeps_its_own_profile(): void
    {
        $values = $this->valuesWith(['-n agent-journal logs journal-signal-check' => 'passed']);

        $this->assertArrayNotHasKey('appArmor', $values);
    }

    /**
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function nodeMemory(): array
    {
        return [
            'small node' => ['4Gi', '323Mi', '161Mi', '512Mi', '512Mi'],
            'large node' => ['32Gi', '2048Mi', '1024Mi', '2048Mi', '1024Mi'],
        ];
    }

    #[DataProvider('nodeMemory')]
    public function test_cluster_memory_scales_core_requests_and_worker_limits(
        string $memory,
        string $large,
        string $medium,
        string $workerLimit,
        string $credentialLimit,
    ): void {
        $values = $this->valuesOnNode($memory);
        $resources = $values['resources'];

        $this->assertSame($large, $resources['app']['requests']['memory']);
        $this->assertSame($large, $resources['postgres']['requests']['memory']);
        $this->assertSame($medium, $resources['redis']['requests']['memory']);
        $this->assertSame($medium, $resources['coreWorker']['requests']['memory']);
        $this->assertSame($workerLimit, $resources['worker']['limits']['memory']);
        $this->assertSame($credentialLimit, $resources['credentials']['limits']['memory']);
        $this->assertSame('2048Mi', $resources['background']['limits']['memory']);
        $this->assertSame('1024Mi', $resources['long']['limits']['memory']);
        $this->assertSame(9, $values['hookWorkers']);
    }

    #[TestWith(['4Gi', 4096])]
    #[TestWith(['8Gi', 8192])]
    #[TestWith(['16Gi', 16384])]
    #[TestWith(['64Gi', 65536])]
    public function test_what_is_set_aside_fits_on_the_node_with_the_pods_an_update_starts_beside_it(
        string $memory,
        int $mebibytes,
    ): void {
        $resources = $this->valuesOnNode($memory)['resources'];
        $amounts = array_map(static fn (array $part): int => (int) $part['requests']['memory'], $resources);
        $workers = File::json(base_path('installer/helm/journal/workers.json'));

        // The app also runs in the pod with the agents, and each of these stands there twice during an update.
        $beside = 2 * $amounts['app'] + $amounts['web'] + $amounts['signals'] + $amounts['hooks'] + $amounts['reverb'];
        $repeated = $amounts['coreWorker'] + (count($workers) - 2) * $amounts['worker'];

        $this->assertLessThan(0.91 * $mebibytes, array_sum($amounts) + $beside + $repeated);
    }

    public function test_a_domain_the_cluster_serves_gets_its_certificate_through_the_traefik_of_k3s(): void
    {
        $values = $this->valuesWith(['-n kube-system get helmchart traefik' => 'traefik'], [
            'JOURNAL_DOMAIN' => 'journal.example.com',
        ]);

        $this->assertSame('journal', $values['ingress']['annotations']['traefik.ingress.kubernetes.io/router.tls.certresolver']);
        $this->assertArrayHasKey('plainAnnotations', $values['ingress']);
    }

    public function test_a_domain_the_cluster_serves_gets_its_certificate_from_the_clusters_cert_manager(): void
    {
        $issuers = 'get clusterissuers -o jsonpath={.items[0].metadata.name}';

        $values = $this->valuesWith([$issuers => 'letsencrypt'], ['JOURNAL_DOMAIN' => 'journal.example.com']);

        $this->assertSame('letsencrypt', $values['ingress']['annotations']['cert-manager.io/cluster-issuer']);
        $this->assertSame('journal-tls', $values['ingress']['tlsSecret']);
    }

    public function test_a_certificate_that_is_refused_is_shown_with_when_the_next_one_can_come(): void
    {
        $reason = 'Failed to create Order: 429 rateLimited: too many certificates (5), retry after 2026-12-22 22:05:59 UTC: see';

        $docker = $this->clusterReplying([
            'get clusterissuers -o jsonpath={.items[0].metadata.name}' => 'letsencrypt',
            'get certificate journal-tls -o json' => '\'{"status":{"conditions":[{"type":"Ready","status":"False"}]}}\'',
            'get orders.acme.cert-manager.io -o json' => "'{\"items\":[{\"status\":{\"state\":\"errored\",\"reason\":\"{$reason}\"}}]}'",
        ]);

        $docker->addExecutable('helm', self::VALUES_KEEPING_HELM);

        $this->publishRelease($docker);

        $run = $this->install($docker, ['JOURNAL_DOMAIN' => 'journal.example.com']);
        $time = [':time' => '2026-12-22 22:05:59 UTC'];

        $this->assertStringContainsString(strtr($this->terminalText('install.certificate_limit'), $time), $run->output);
    }

    public function test_the_install_keeps_a_folder_from_which_the_journal_updates_itself(): void
    {
        $docker = $this->localCluster();
        $commit = $this->publishRelease($docker);

        $this->install($docker, ['JOURNAL_DOMAIN' => 'journal.example.com']);

        $settings = (string) file_get_contents("{$docker->home}/agent-journal-cluster/.env");

        $this->assertStringContainsString("JOURNAL_PLACE=cluster\n", $settings);
        $this->assertStringContainsString("JOURNAL_ADDRESS=https://journal.example.com\n", $settings);
        $this->assertSame("{$commit}\n", file_get_contents("{$docker->home}/agent-journal-cluster/.installed-commit"));
    }

    public function test_a_folder_that_holds_something_else_is_left_alone(): void
    {
        $docker = $this->localCluster();

        $this->publishRelease($docker);

        mkdir("{$docker->home}/agent-journal-cluster");

        $run = $this->install($docker);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertStringContainsString('JOURNAL_FOLDER', $run->output);
        $this->assertSame(['.', '..'], scandir("{$docker->home}/agent-journal-cluster"));
    }

    public function test_a_database_pod_that_never_got_ready_is_taken_away_before_the_database_starts_again(): void
    {
        $docker = RecordedDocker::fromFile($this->recording('docker'));

        $docker->addRecordedExecutable('kubectl', $this->recording('kubectl-stuck'));

        $this->addClusterPrograms($docker);

        $this->publishRelease($docker);

        $run = $this->install($docker);
        $calls = $docker->calls();
        $removal = 'kubectl --request-timeout=15s -n agent-journal delete pod postgres-0 --force --grace-period=0';

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertContains($removal, $calls);
        $this->assertLessThan($this->stageAt($calls, 'data'), array_search($removal, $calls, true));
    }

    public function test_a_stage_that_fails_ends_the_install_and_says_where_to_read_why(): void
    {
        $docker = $this->localCluster();

        $docker->addExecutable('helm', self::FAILING_HELM);

        $this->publishRelease($docker);

        $run = $this->install($docker);
        $failure = str_replace(':namespace', 'agent-journal', $this->terminalText('install.cluster_stage_failed'));

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($failure, $run->output.$run->errorOutput);
    }

    public function test_a_part_that_keeps_stopping_ends_the_wait_and_says_which_part_and_what_it_printed(): void
    {
        $docker = $this->localCluster();

        $docker->addExecutable('helm', self::WAITING_HELM);

        mkdir("{$docker->home}/recorded");

        rename("{$docker->home}/bin/kubectl", "{$docker->home}/recorded/kubectl");

        $docker->addExecutable('kubectl', <<<'SH'
            #!/bin/sh
            case "$*" in
                *'get pods -o json')
                    echo '{"items":[{"metadata":{"name":"journal-0"},"status":{"containerStatuses":[
                        {"name":"app","restartCount":4,"state":{"waiting":{"reason":"CrashLoopBackOff"}}}]}}]}'
                    ;;
                *'logs journal-0 -c app --previous'*) echo 'the port is taken' ;;
                *) exec "$HOME/recorded/kubectl" "$@" ;;
            esac
            SH);

        $this->publishRelease($docker);

        $run = $this->install($docker);

        $names = [
            ':namespace' => 'agent-journal',
            ':pod' => 'journal-0',
            ':part' => 'app',
        ];

        $failure = strtr($this->terminalText('install.cluster_part_stopping'), $names);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($failure, $run->output.$run->errorOutput);
        $this->assertStringContainsString('the port is taken', $run->output.$run->errorOutput);
    }

    public function test_a_pod_without_room_ends_the_wait_and_says_which_one(): void
    {
        $docker = $this->localCluster();

        $docker->addExecutable('helm', self::WAITING_HELM);

        File::makeDirectory("{$docker->home}/recorded");

        File::move("{$docker->home}/bin/kubectl", "{$docker->home}/recorded/kubectl");

        $docker->addExecutable('kubectl', <<<'SH'
            #!/bin/sh
            case "$*" in
                *'get pods -o json')
                    echo '{"items":[{"metadata":{"name":"postgres-0"},"status":{"phase":"Pending","conditions":[
                        {"type":"PodScheduled","status":"False","lastTransitionTime":"2026-01-01T00:00:00Z",
                        "message":"0/1 nodes are available: 1 Insufficient memory."}]}}]}'
                    ;;
                *) exec "$HOME/recorded/kubectl" "$@" ;;
            esac
            SH);

        $this->publishRelease($docker);

        $run = $this->install($docker);
        $failure = str_replace(':pod', 'postgres-0', $this->terminalText('install.cluster_no_room'));

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($failure, $run->output.$run->errorOutput);
    }

    public function test_a_key_the_cluster_does_not_take_ends_the_install_before_anything_starts(): void
    {
        $docker = $this->localCluster();

        mkdir("{$docker->home}/recorded");

        rename("{$docker->home}/bin/kubectl", "{$docker->home}/recorded/kubectl");

        $docker->addExecutable('kubectl', <<<'SH'
            #!/bin/sh
            case "$*" in *'create secret generic journal-signals'*) exit 1 ;; esac
            exec "$HOME/recorded/kubectl" "$@"
            SH);

        $this->publishRelease($docker);

        $run = $this->install($docker);
        $failure = str_replace(':namespace', 'agent-journal', $this->terminalText('install.cluster_refused'));

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString($failure, $run->output.$run->errorOutput);
        $this->assertSame([], preg_grep('/^helm upgrade /', $docker->calls()));
    }

    public function test_a_cluster_that_does_not_answer_stops_before_anything_is_built(): void
    {
        $docker = RecordedDocker::fromFile($this->recording('docker'));

        $this->docker = $docker;

        $docker->addRecordedExecutable('kubectl', $this->recording('kubectl-silent'));

        $this->publishRelease($docker);

        $run = $this->install($docker);

        $this->assertFalse($run->hasSucceeded());

        $this->assertStringContainsString(
            $this->terminalText('install.cluster_silent'),
            $run->output.$run->errorOutput,
        );

        $this->assertSame([], $this->builds($docker->calls()));
    }

    public function test_without_a_registry_or_a_single_node_cluster_here_the_images_are_refused_before_the_cluster_changes(): void
    {
        $docker = $this->localCluster();

        $docker->removeTool('k3s');

        $this->publishRelease($docker);

        $run = $this->install($docker);

        $this->assertFalse($run->hasSucceeded());

        $this->assertStringContainsString(
            $this->terminalText('install.cluster_images_unloaded'),
            $run->output.$run->errorOutput,
        );

        $this->assertNotContains('kubectl --request-timeout=15s create namespace agent-journal', $docker->calls());
    }

    /**
     * The chart's values of an install in a cluster whose kubectl gives these answers before the recorded ones.
     *
     * @param  array<string, string>  $replies
     * @param  array<string, string>  $settings
     * @return array<string, mixed>
     */
    private function valuesWith(array $replies, array $settings = []): array
    {
        $docker = $this->clusterReplying($replies);

        $docker->addExecutable('helm', self::VALUES_KEEPING_HELM);

        $this->publishRelease($docker);

        $this->install($docker, $settings);

        return json_decode((string) file_get_contents("{$docker->home}/chart-values.json"), true);
    }

    /**
     * The chart's values for a cluster of one node with this much memory.
     *
     * @param  string  $memory
     * @return array<string, mixed>
     */
    private function valuesOnNode(string $memory): array
    {
        $nodes = '{"items":[{"kind":"Node","metadata":{"name":"node"},"status":{"allocatable":'
            .'{"cpu":"12","memory":"'.$memory.'"}}}]}';

        return $this->valuesWith(['get nodes,pods --all-namespaces -o json' => escapeshellarg($nodes)]);
    }

    /**
     * A local cluster whose kubectl gives these answers to the calls that end so, and the recorded ones to every other.
     *
     * @param  array<string, string>  $replies
     * @return RecordedDocker
     */
    private function clusterReplying(array $replies): RecordedDocker
    {
        $docker = $this->localCluster();
        $cases = '';

        foreach ($replies as $call => $reply) {
            $cases .= "    *'{$call}') echo {$reply}; exit 0 ;;\n";
        }

        // The recorded one answers under its own name, so it keeps that in a folder beside the others.
        mkdir("{$docker->home}/recorded");

        rename("{$docker->home}/bin/kubectl", "{$docker->home}/recorded/kubectl");

        $docker->addExecutable('kubectl', "#!/bin/sh\ncase \"$*\" in\n{$cases}    *' apply '* | *' run '*) exit 0 ;;\nesac\nexec \"\$HOME/recorded/kubectl\" \"$@\"\n");

        return $docker;
    }

    /**
     * A world whose docker, kubectl, helm and k3s answer as the recorded k3s on this machine did.
     */
    private function localCluster(): RecordedDocker
    {
        $docker = RecordedDocker::fromFile($this->recording('docker'));

        $this->addClusterPrograms($docker);

        return $docker;
    }

    /**
     * Adds the recorded kubectl, helm and k3s of this machine to the world, after what it answers first.
     */
    private function addClusterPrograms(RecordedDocker $docker): void
    {
        $this->docker = $docker;

        $docker->addRecordedExecutable('kubectl', $this->recording('kubectl'));
        $docker->addRecordedExecutable('helm', $this->recording('helm'));
        $docker->addRecordedExecutable('k3s', $this->recording('k3s'));
        $docker->addExecutable('sudo', "#!/bin/sh\nexec \"\$@\"\n");
        $docker->addExecutable('df', "#!/bin/sh\necho head\necho '/dev/disk 104857600 52428800 52428800 50% /'\n");
    }

    /**
     * Serves the branch's tarball from the world's home folder and gives its commit.
     */
    private function publishRelease(RecordedDocker $docker): string
    {
        $this->repository = new ReleaseRepository($docker->home);

        return $this->repository->addProjectFiles([
            '.env.example',
            'compose.yaml',
            'scripts/lib',
            'installer',
            'resources/terminal/lib/texts.sh',
            'resources/terminal/texts.tsv',
        ])->publish();
    }

    /**
     * Runs install.sh in the world for a cluster, from the repository it published, with the settings given.
     *
     * @param  RecordedDocker  $docker
     * @param  array<string, string>  $settings
     * @return ShellRun
     */
    private function install(RecordedDocker $docker, array $settings = []): ShellRun
    {
        $script = dirname(__DIR__, 2).'/install.sh';
        $address = $this->repository?->address() ?? '';

        return $docker->run($script, $settings + [
            'JOURNAL_PLACE' => 'cluster',
            'JOURNAL_REPOSITORY' => $address,
            'JOURNAL_BRANCH' => 'version-6',
        ]);
    }

    /**
     * The screens the installer shows one after the other when the place is chosen, each played by its name.
     */
    private function screensOf(RecordedDocker $docker, string $machine): string
    {
        $root = dirname(__DIR__, 2);
        $script = "{$docker->home}/screens.sh";

        // The first screen reads the keys of a terminal, which a test has none of.
        file_put_contents("{$docker->home}/install-menu.sh", str_replace(
            ' < /dev/tty > /dev/null 2> /dev/tty',
            '',
            (string) file_get_contents("$root/installer/lib/install-menu.sh"),
        ));

        file_put_contents($script, <<<SH
            set -eu
            . "$root/installer/lib/cluster.sh"
            . "$root/installer/lib/agents-docker.sh"
            . "$root/installer/lib/install-docker.sh"
            . "$root/installer/lib/install-location.sh"
            . "\$HOME/install-menu.sh"
            INSTALL_WORK=\$HOME/work
            run_one_screen() { :; }
            offer_docker() { echo docker >> "\$HOME/screens"; }
            inspect_machine() { echo checks >> "\$HOME/screens"; }
            choose_machine() { echo place >> "\$HOME/screens"; echo '{"place": "$machine", "address": "a"}' > "\$(print_location_file)"; }
            choose_install_location() { echo location >> "\$HOME/screens"; }
            : > "\$HOME/screens"
            install_menu_run "$root" folder address:1
            SH);

        $run = $docker->run($script);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);

        return trim((string) file_get_contents("{$docker->home}/screens"));
    }

    /**
     * The place among the calls of the helm install of the chart's stage.
     *
     * @param  list<string>  $calls
     * @param  string  $stage
     * @return int
     */
    private function stageAt(array $calls, string $stage): int
    {
        $found = preg_grep("/^helm upgrade --install journal .* --set-string stage=$stage /", $calls) ?: [];

        $this->assertNotEmpty($found, $stage);

        return (int) array_key_first($found);
    }

    /**
     * The images of the journal at the commit, in the order they are built.
     *
     * @param  string  $commit
     * @return list<string>
     */
    private function imagesOf(string $commit): array
    {
        return array_map(
            static fn (string $name): string => "journal/{$name}:{$commit}",
            ['app', 'credentials', 'web', 'hooks', 'tunnel', 'artifact-viewer'],
        );
    }

    /**
     * The docker builds among the calls.
     *
     * @param  list<string>  $calls
     * @return list<string>
     */
    private function builds(array $calls): array
    {
        return array_values(preg_grep('/^build /', $calls) ?: []);
    }

    /**
     * The calls with the default registry's name left out of each image.
     *
     * @param  list<string>  $calls
     * @return list<string>
     */
    private function withoutRegistry(array $calls): array
    {
        return str_replace('docker.io/', '', $calls);
    }

    /**
     * The text the installer prints for the key, as the terminal texts hold it.
     */
    private function terminalText(string $key): string
    {
        $texts = (string) file_get_contents(dirname(__DIR__, 2).'/resources/terminal/texts.tsv');

        preg_match('/^'.preg_quote($key, '/')."\t(.*)$/m", $texts, $found);

        return $found[1] ?? '';
    }

    /**
     * The path of a recording of the cluster install's programs.
     */
    private function recording(string $name): string
    {
        return dirname(__DIR__)."/Recordings/Cluster/$name.json";
    }
}
