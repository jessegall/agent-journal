<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/build.sh')]
final class BuildScriptTest extends EngineTestCase
{
    /**
     * A docker that notes each call with the build's jobs and says how many processors the machine has.
     */
    private const string DOCKER = <<<'SH'
        #!/bin/sh
        echo "$* jobs=${JOURNAL_BUILD_JOBS:-}" >> "$HOME/calls"
        case "$1 $2" in
            'info --format') case $3 in *NCPU*) cat "$HOME/processors" ;; *) echo "$HOME" ;; esac ;;
            'compose config') echo 'name: journal' ;;
        esac
        SH;

    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::missing();

        $this->docker->addExecutable('docker', self::DOCKER);

        $this->diskUsed(40);

        File::put("{$this->docker->home}/services", "app journal-app\nhooks journal-hooks\n");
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

    public function test_a_small_machine_builds_one_service_at_a_time_with_half_its_processors(): void
    {
        File::put("{$this->docker->home}/processors", "2\n");

        $this->runScript('build_compose_images "$HOME/services"');

        $this->assertSame(['compose build app jobs=1', 'compose build hooks jobs=1'], $this->builds());
    }

    public function test_a_larger_machine_builds_as_docker_does(): void
    {
        File::put("{$this->docker->home}/processors", "8\n");

        $this->runScript('build_compose_images "$HOME/services"');

        $this->assertSame(['compose build jobs='], $this->builds());
        $this->assertStringNotContainsString('image prune', File::get("{$this->docker->home}/calls"));
    }

    public function test_a_full_disk_loses_the_dangling_images_before_the_build(): void
    {
        File::put("{$this->docker->home}/processors", "8\n");

        $this->diskUsed(85);

        $this->runScript('build_compose_images "$HOME/services"');

        $calls = File::get("{$this->docker->home}/calls");
        $pruned = strpos($calls, 'image prune -f --filter label=com.docker.compose.project=journal');

        $this->assertIsInt($pruned);
        $this->assertGreaterThan($pruned, strpos($calls, 'compose build'));
    }

    #[TestWith([40, []])]
    #[TestWith([85, ['docker.io/journal/app:old']])]
    public function test_a_full_k3s_loses_only_the_journal_images_nothing_uses(int $used, array $removed): void
    {
        $this->diskUsed($used);

        $this->docker->addExecutable('sudo', "#!/bin/sh\nexec \"\$@\"\n");

        $this->docker->addExecutable('kubectl', <<<'SH'
            #!/bin/sh
            echo '{"items":[{"spec":{"containers":[{"image":"docker.io/journal/web:kept"}]}}]}'
            SH);

        $this->docker->addExecutable('k3s', <<<'SH'
            #!/bin/sh
            if [ "$3" = ls ]; then
                printf 'docker.io/journal/%s\n' app:old app:installed app:previous hooks:next web:kept
                echo docker.io/library/postgres:18
            else
                echo "$4" >> "$HOME/removed"
            fi
            SH);

        $this->runScript("read_installed_commit() { echo installed; }\nclear_unused_k3s_images docker.io/journal next");

        $file = "{$this->docker->home}/removed";

        $this->assertSame($removed, File::exists($file) ? array_values(array_filter(explode("\n", File::get($file)))) : []);
    }

    /**
     * @return void
     */
    private function diskUsed(int $percent): void
    {
        $this->docker->addExecutable('df', "#!/bin/sh\necho head\necho '/dev/a 100 {$percent} 10 {$percent}% /'\n");
    }

    /**
     * @return void
     */
    private function runScript(string $commands): void
    {
        $library = dirname(__DIR__, 2).'/scripts/lib/build.sh';

        File::put("{$this->docker->home}/script.sh", "set -eu\n. '{$library}'\n{$commands}\n");

        $run = $this->docker->run("{$this->docker->home}/script.sh");

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);
    }

    /**
     * @return list<string>
     */
    private function builds(): array
    {
        $calls = explode("\n", File::get("{$this->docker->home}/calls"));

        return array_values(array_filter($calls, fn (string $call): bool => str_starts_with($call, 'compose build')));
    }
}
