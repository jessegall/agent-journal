<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Taking ready-made images, run for real over a small release with a made-up docker that keeps every call.
 */
#[TestSubject('scripts/lib/pull-images.sh')]
final class PullImagesScriptTest extends EngineTestCase
{
    private const string PINNED = 'ghcr.io/jessegall/agent-journal-';

    private string $folder;

    private string $digest;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-pull-'.Str::random(8);
        $this->digest = 'sha256:'.str_repeat('a', 64);

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/release/installer");
        File::put("{$this->folder}/release/.dockerignore", "*\n!artisan\n");
        File::put("{$this->folder}/release/artisan", 'artisan');
        File::put("{$this->folder}/release/.env", "VITE_REVERB_APP_KEY=journal6\n");
        File::put("{$this->folder}/bin/docker", <<<'SH'
            #!/bin/sh
            echo "$*" >> "$WORLD/calls"
            case $1 in
                info) echo x86_64 ;;
                pull) case $2 in *"$FAILS"*) exit 1 ;; *"$HANGS"*) exec sleep 5 ;; esac ;;
                build) [ "$FAILS" != ngrok ] || exit 1 ;;
            esac
            SH);
        chmod("{$this->folder}/bin/docker", 0755);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
    }

    public function test_images_of_these_files_are_taken_by_digest_and_named_only_once_all_are_there(): void
    {
        $this->pin($this->inputs(), $this->digest);

        $process = $this->pull();

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $this->assertSame([
            'info --format {{.Architecture}}',
            'pull '.self::PINNED."web@{$this->digest}",
            'pull '.self::PINNED."tunnel@{$this->digest}",
            'tag '.self::PINNED."web@{$this->digest} journal-web",
            'build --file .docker/app/Dockerfile --target tunnel-with-ngrok --build-arg TUNNEL_BASE='
                .self::PINNED."tunnel@{$this->digest} --label journal.installation= --tag journal-tunnel .",
        ], $this->calls());
    }

    #[TestWith(['other files'])]
    #[TestWith(['own key'])]
    #[TestWith(['a tag for a digest'])]
    #[TestWith(['a pull that fails'])]
    public function test_anything_that_does_not_hold_leaves_every_image_to_be_built_and_says_so(string $fault): void
    {
        $this->pin(
            $fault === 'other files' ? str_repeat('0', 64) : $this->inputs(),
            $fault === 'a tag for a digest' ? 'latest' : $this->digest,
        );

        if ($fault === 'own key') {
            File::put("{$this->folder}/release/.env", "VITE_REVERB_APP_KEY=own\n");
        }

        $process = $this->pull($fault === 'a pull that fails' ? 'tunnel' : 'nothing');

        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('images.building_instead', $process->getErrorOutput());
        $this->assertSame([], preg_grep('/^(tag|build) /', $this->calls()));
    }

    public function test_a_download_that_never_ends_is_given_up_and_the_images_are_built(): void
    {
        $this->pin($this->inputs(), $this->digest);

        $process = $this->pull(hangs: 'web', seconds: '0');

        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('images.building_instead', $process->getErrorOutput());
        $this->assertSame([], preg_grep('/^(tag|build) /', $this->calls()));
    }

    public function test_the_tunnel_is_taken_without_ngrok_when_only_that_cannot_be_downloaded(): void
    {
        $this->pin($this->inputs(), $this->digest);

        $process = $this->pull(fails: 'ngrok');

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $this->assertStringContainsString('images.without_ngrok', $process->getErrorOutput());
        $this->assertContains('tag '.self::PINNED."tunnel@{$this->digest} journal-tunnel", $this->calls());
    }

    public function test_a_release_that_names_no_images_is_built_without_a_word(): void
    {
        $process = $this->pull();

        $this->assertFalse($process->isSuccessful());
        $this->assertSame('', $process->getErrorOutput());
        $this->assertSame([], $this->calls());
    }

    private function pin(string $inputs, string $digest): void
    {
        $image = ['amd64' => $digest, 'arm64' => $digest];

        File::put("{$this->folder}/release/installer/images.json", json_encode([
            'inputs' => $inputs,
            'images' => ['web' => $image, 'tunnel' => $image],
        ]));
    }

    private function inputs(): string
    {
        return trim($this->shell('print_image_inputs_digest .')->getOutput());
    }

    private function pull(string $fails = 'nothing', string $hangs = 'nothing', string $seconds = '60'): Process
    {
        $command = 'pull_release_images $(name_project_images journal web tunnel)';

        return $this->shell($command, $fails, $hangs, $seconds);
    }

    private function shell(
        string $command,
        string $fails = 'nothing',
        string $hangs = 'nothing',
        string $seconds = '60',
    ): Process {
        $libraries = base_path('scripts/lib');
        $script = 'print_text() { echo "$1"; }'."\n"
            .". $libraries/settings.sh; . $libraries/installation.sh; . $libraries/image-inputs.sh; . $libraries/cluster-journal.sh\n"
            .". $libraries/pull-images.sh\n$command";

        $process = new Process(['sh', '-c', $script], "{$this->folder}/release", [
            'PATH' => "{$this->folder}/bin:".getenv('PATH'),
            'WORLD' => $this->folder,
            'FAILS' => $fails,
            'HANGS' => $hangs,
            'JOURNAL_PULL_SECONDS' => $seconds,
        ]);
        $process->run();

        return $process;
    }

    /**
     * @return list<string>
     */
    private function calls(): array
    {
        if (! File::exists("{$this->folder}/calls")) {
            return [];
        }

        return array_values(array_filter(explode("\n", (string) file_get_contents("{$this->folder}/calls"))));
    }
}
