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

/**
 * Covers building the images of a commit on another machine, with an ssh that runs its line here beside a second Docker.
 */
#[TestSubject('scripts/lib/build-elsewhere.sh')]
final class BuildElsewhereScriptTest extends EngineTestCase
{
    use MakesCommitCheckouts;

    private const string LAYERS = '{{json .RootFS.Layers}}';

    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFiles([]);
        $this->giveCommit($this->docker);
        $this->giveOtherMachine();

        $config = [
            'services' => [
                'hooks' => [
                    'image' => 'journal-hooks',
                    'build' => [
                        'dockerfile' => '.docker/hooks/Dockerfile',
                        'args' => ['BUILD_JOBS' => '2', 'GREETING' => "it's a \$HOME"],
                    ],
                ],
            ],
        ];

        $this->docker->respond([...$this->composeCall(), 'config', '--format', 'json'], json_encode($config));
        $this->docker->respond(['info', '--format', '{{.Architecture}}'], "aarch64\n");
        $this->docker->respond(['load']);
        $this->docker->respond(['image', 'ls', '--format', '{{.Tag}}', 'journal-ready/hooks'], "earlier\n");
        $this->docker->respond(['image', 'rm', '@ANY@']);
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

    public function test_it_builds_there_from_the_commit_and_brings_the_image_here(): void
    {
        $this->docker->respond(['image', 'inspect', '--format', self::LAYERS, '@ANY@'], "[\"sha256:one\"]\n");

        $run = $this->build();

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertStringContainsString('images.built_elsewhere', $run->output);

        $there = File::get("{$this->docker->home}/there.log");

        $this->assertStringContainsString("--build-arg GREETING=it's a \$HOME ", $there);
        $this->assertStringNotContainsString('BUILD_JOBS', $there);
        $this->assertStringContainsString('build --quiet', $there);
        $this->assertContains('load', $this->docker->calls());
        $this->assertContains('image rm journal-ready/hooks:earlier', $this->docker->calls());
    }

    public function test_an_image_with_other_layers_here_is_removed_again(): void
    {
        $this->docker->respond(['image', 'inspect', '--format', self::LAYERS, '@ANY@'], "[\"sha256:two\"]\n");

        $run = $this->build();

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('images.other_machine_differs', $run->output);
        $this->assertNotEmpty(preg_grep('~^image rm journal-ready/hooks:[0-9a-f]{64}$~', $this->docker->calls()));
    }

    #[TestWith(['x86_64', 0], 'another processor type')]
    #[TestWith(['aarch64', 255], 'a machine that is off')]
    public function test_a_machine_that_cannot_build_for_this_one_fails_without_a_build(
        string $processor,
        int $connection,
    ): void {
        $run = $this->build(['THERE_PROCESSOR' => $processor, 'SSH_EXIT' => (string) $connection]);

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringNotContainsString('build ', File::exists("{$this->docker->home}/there.log")
            ? File::get("{$this->docker->home}/there.log")
            : '');
        $this->assertNotContains('load', $this->docker->calls());
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function build(array $environment = []): ShellRun
    {
        return $this->docker->run(base_path('tests/Fixtures/Development/build-elsewhere.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'CHECKOUT' => self::COMMIT,
            ...$environment,
        ]);
    }

    private function giveOtherMachine(): void
    {
        File::ensureDirectoryExists("{$this->docker->home}/there");

        $this->docker->addExecutable('ssh', <<<'SH'
            #!/bin/sh
            [ "${SSH_EXIT:-0}" = 0 ] || exit "$SSH_EXIT"
            while [ "$1" = -o ]; do shift 2; done
            PATH="$HOME/there:$PATH" sh -c "$2"
            SH);

        File::put("{$this->docker->home}/there/docker", <<<'SH'
            #!/bin/sh
            printf '%s \n' "$*" >> "$HOME/there.log"
            case $1 in
                info) echo "${THERE_PROCESSOR:-aarch64}" ;;
                save) echo image ;;
                image) [ "$2" != inspect ] || echo '["sha256:one"]' ;;
            esac
            SH);

        chmod("{$this->docker->home}/there/docker", 0755);
    }
}
