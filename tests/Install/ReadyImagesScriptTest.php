<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * Covers an update taking an image that was built from the commit's files in place of building it.
 */
#[TestSubject('scripts/lib/ready-images.sh')]
final class ReadyImagesScriptTest extends EngineTestCase
{
    use MakesCommitCheckouts;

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

        $config = [
            'services' => [
                'web' => ['image' => 'journal-web', 'build' => ['dockerfile' => '.docker/web/Dockerfile']],
                'hooks' => ['image' => 'journal-hooks', 'build' => ['dockerfile' => '.docker/hooks/Dockerfile']],
            ],
        ];

        $this->docker->respond([...$this->composeCall(), 'config', '--format', 'json'], json_encode($config));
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

    public function test_an_image_of_the_commits_mark_is_taken_and_only_the_others_are_built(): void
    {
        $this->docker->respond(['image', 'inspect', '@ANY@']);
        $this->docker->respond(['image', 'tag', '@ANY@', 'journal-web']);
        $this->docker->respond(['image', 'tag', '@ANY@', 'journal-hooks'], exit: 1);

        $run = $this->takeImages(self::COMMIT);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertStringContainsString("unbuilt=hooks\n", $run->output);
        $this->assertStringContainsString('images.taken_ready', $run->output);
        $this->assertNotEmpty(preg_grep('~^image tag journal-ready/web:[0-9a-f]{64} journal-web$~', $this->docker->calls()));
    }

    public function test_a_folder_that_is_not_the_checkout_of_a_commit_builds_as_before(): void
    {
        File::ensureDirectoryExists("{$this->docker->home}/releases/local");

        $run = $this->takeImages('local');

        $this->assertStringContainsString("unbuilt=web hooks\n", $run->output);
        $this->assertSame([], $this->docker->calls());
    }

    public function test_the_machine_named_in_the_settings_is_asked_for_the_images_that_are_not_here(): void
    {
        File::put("{$this->docker->home}/.env", "JOURNAL_BUILD_MACHINE=builder\n");
        File::ensureDirectoryExists("{$this->docker->home}/scripts/lib");

        File::put(
            "{$this->docker->home}/scripts/lib/build-elsewhere.sh",
            'printf \'%s\n\' "$*" > "$HOME/asked"'."\n".'exit 1'."\n",
        );

        $this->docker->respond(['image', 'inspect', '@ANY@'], exit: 1);
        $this->docker->respond(['image', 'tag', '@ANY@', '@ANY@'], exit: 1);

        $run = $this->takeImages(self::COMMIT);

        $checkout = "{$this->docker->home}/releases/".self::COMMIT;

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);
        $this->assertSame("builder {$checkout} web hooks\n", File::get("{$this->docker->home}/asked"));
        $this->assertStringContainsString('images.other_machine_failed', $run->output);
        $this->assertStringContainsString("unbuilt=web hooks\n", $run->output);
    }

    private function takeImages(string $checkout): ShellRun
    {
        return $this->docker->run(base_path('tests/Fixtures/Development/take-ready-images.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'CHECKOUT' => $checkout,
        ]);
    }
}
