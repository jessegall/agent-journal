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
 * The start of a service in a cluster, beside a mock php that reaches the database after so many tries.
 */
#[TestSubject('installer/helm/journal/files/client.sh')]
final class PodStartScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    #[TestWith([1, 1], 'a database that answers at once')]
    #[TestWith([4, 4], 'a database that lets the pod in a moment later')]
    #[TestWith([40, 40], 'a database that starts up for minutes')]
    public function test_the_service_starts_once_the_database_lets_it_in(int $opensAt, int $tries): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'getent', 'echo "10.43.0.9 STREAM web"');
        $this->addCommand($folder, 'sleep', 'exit 0');
        $this->addCommand($folder, 'php', <<<SH
            echo try >> {$folder}/tries
            [ "\$(grep -c try {$folder}/tries)" -ge {$opensAt} ]
            SH);

        $script = base_path('installer/helm/journal/files/client.sh');
        $service = ['sh', '-c', 'echo "$JOURNAL_DOCKER_JOURNAL_ADDRESS"'];
        $run = Process::env($this->environmentIn($folder))->run(['sh', $script, ...$service]);

        $this->assertSame("10.43.0.9\n", $run->output(), $run->errorOutput());
        $this->assertCount($tries, File::lines("{$folder}/tries")->filter());
    }

    public function test_a_worker_says_what_the_database_answers_and_counts_as_alive_while_it_waits(): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'getent', 'echo "10.43.0.9 STREAM web"');
        $this->addCommand($folder, 'sleep', 'exit 0');
        $this->addCommand($folder, 'php', <<<SH
            echo try >> {$folder}/tries
            [ "\$(grep -c try {$folder}/tries)" -ge 8 ] || { echo 'the database system is starting up'; exit 1; }
            SH);

        $script = base_path('installer/helm/journal/files/client.sh');
        $environment = [...$this->environmentIn($folder), 'JOURNAL_WORKER_HEARTBEAT' => "{$folder}/heartbeat"];
        $run = Process::env($environment)->run(['sh', $script, 'sh', '-c', 'echo started']);
        $line = 'Waiting for the database: the database system is starting up';

        $this->assertSame("started\n", $run->output(), $run->errorOutput());
        $this->assertSame(2, substr_count($run->errorOutput(), $line));
        $this->assertFileExists("{$folder}/heartbeat");
    }

    public function test_the_service_waits_until_the_cluster_knows_where_the_journal_is(): void
    {
        $folder = $this->scriptFolder();

        $this->addCommand($folder, 'getent', <<<SH
            echo try >> {$folder}/tries
            [ "\$(grep -c try {$folder}/tries)" -ge 3 ] && echo "10.43.0.9 STREAM web"
            SH);
        $this->addCommand($folder, 'sleep', 'exit 0');
        $this->addCommand($folder, 'php', 'exit 0');

        $script = base_path('installer/helm/journal/files/client.sh');
        $service = ['sh', '-c', 'echo "$JOURNAL_DOCKER_JOURNAL_ADDRESS"'];
        $run = Process::env($this->environmentIn($folder))->run(['sh', $script, ...$service]);

        $this->assertSame("10.43.0.9\n", $run->output(), $run->errorOutput());
        $this->assertCount(3, File::lines("{$folder}/tries")->filter());
    }
}
