<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('installer/lib/build-in-k3s.sh')]
final class BuildInK3sScriptTest extends EngineTestCase
{
    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::missing();

        $tools = "{$this->docker->home}/store/buildkit-v0.35.2/bin";

        File::ensureDirectoryExists($tools);

        foreach (['buildkitd', 'buildctl'] as $program) {
            File::put("{$tools}/{$program}", $program === 'buildkitd'
                ? "#!/bin/sh\necho \"buildkitd \$*\" >> \"\$HOME/calls\"\nexec sleep 30\n"
                : <<<'SH'
                    #!/bin/sh
                    shift 2
                    case "$1" in
                        debug) grep -q '^buildkitd ' "$HOME/calls" ;;
                        *) echo "buildctl $*" >> "$HOME/calls" ;;
                    esac
                    SH);

            File::chmod("{$tools}/{$program}", 0755);
        }

        $this->docker->addExecutable('k3s', "#!/bin/sh\n");
        $this->docker->addExecutable('nice', "#!/bin/sh\necho \"nice \$2\" >> \"\$HOME/calls\"\nshift 2\nexec \"\$@\"\n");
        $this->docker->addExecutable('ionice', "#!/bin/sh\necho \"ionice \$2 \$4\" >> \"\$HOME/calls\"\nshift 4\nexec \"\$@\"\n");
        $this->docker->addExecutable('systemctl', "#!/bin/sh\necho \"systemctl \$*\" >> \"\$HOME/calls\"\n");

        $this->docker->addExecutable('systemd-run', <<<'SH'
            #!/bin/sh
            while [ "${1#--}" != "$1" ]; do shift; done
            [ "$1" = true ] || exec "$@"
            SH);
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

    public function test_a_small_machine_builds_the_images_in_turn_and_gives_way(): void
    {
        $calls = $this->build(2, 4_000_000);

        $this->assertStringContainsString(
            'systemctl --no-ask-password set-property --runtime journalbuild.slice CPUWeight=1 IOWeight=1 CPUQuota=100% MemoryHigh=2000000K',
            $calls,
        );

        $this->assertStringContainsString('nice 19', $calls);
        $this->assertStringContainsString('ionice 2 7', $calls);
        $this->assertStringContainsString('--oci-max-parallelism 1', $calls);

        preg_match_all('/name=docker\.io\/journal\/([\w-]+):next/', $calls, $images);

        $this->assertSame(['app', 'credentials', 'web', 'hooks', 'tunnel', 'artifact-viewer'], $images[1]);
        $this->assertSame(6, substr_count($calls, '--opt cgroup-parent=journalbuild.slice'));
        $this->assertSame(2, substr_count($calls, 'build-arg:BUILD_JOBS=1'));
    }

    #[TestWith([0, 'MemoryHigh=infinity'])]
    #[TestWith([4_000_000, 'MemoryHigh=2000000K'])]
    public function test_the_memory_is_limited_only_where_swap_can_take_what_does_not_fit(int $swap, string $limit): void
    {
        $this->assertStringContainsString($limit, $this->build(8, $swap));
    }

    public function test_a_larger_machine_keeps_its_processors(): void
    {
        $calls = $this->build(8, 4_000_000);

        $this->assertStringContainsString('CPUQuota= ', $calls);
        $this->assertStringNotContainsString('--oci-max-parallelism', $calls);
        $this->assertStringNotContainsString('BUILD_JOBS', $calls);
    }

    public function test_a_next_try_builds_only_the_images_k3s_does_not_hold_whole(): void
    {
        $this->docker->addExecutable('k3s', <<<'SH'
            #!/bin/sh
            [ "$3" = check ] || exit 0
            case "$5" in *journal/hooks:* | *journal/app:*) echo "${5#name==}" ;; esac
            SH);

        $calls = $this->build(2, 4_000_000);

        preg_match_all('/name=docker\.io\/journal\/([\w-]+):next/', $calls, $images);

        $this->assertSame(['credentials', 'web', 'tunnel', 'artifact-viewer'], $images[1]);
    }

    public function test_for_an_extension_only_the_app_is_built_under_a_tag_of_its_own(): void
    {
        $list = '{"extensions":[{"package":"acme/box-labels"}]}';

        File::ensureDirectoryExists("{$this->docker->home}/extensions");
        File::put("{$this->docker->home}/extensions/installed.json", $list);

        $calls = $this->build(2, 4_000_000, 'app');

        preg_match_all('/name=docker\.io\/journal\/([^,]+)/', $calls, $images);

        $this->assertSame(['app:next-'.substr(hash('sha256', $list), 0, 12)], $images[1]);
    }

    /**
     * @param  int  $processors
     * @param  int  $swap
     * @param  string  $only  the one image to build; every image when it names none
     * @return string
     */
    private function build(int $processors, int $swap, string $only = ''): string
    {
        $home = $this->docker->home;

        $this->docker->addExecutable('nproc', "#!/bin/sh\necho {$processors}\n");

        File::put("{$home}/memory", "MemTotal: 4000000 kB\nSwapTotal: {$swap} kB\n");

        $script = dirname(__DIR__, 2).'/installer/lib/build-in-k3s.sh';

        File::put("{$home}/script.sh", "sh '{$script}' '{$home}' docker.io/journal next {$only} < /dev/null\n");

        $run = $this->docker->run("{$home}/script.sh", [
            'JOURNAL_BUILD_STORE' => "{$home}/store",
            'JOURNAL_MEMORY_FACTS' => "{$home}/memory",
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->output.$run->errorOutput);

        return File::get("{$home}/calls");
    }
}
