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
 * Writing the digests of a release into the checkout, run for real with a made-up gh in place of GitHub's.
 */
#[TestSubject('.github/scripts/pin-images.sh')]
final class PinImagesScriptTest extends EngineTestCase
{
    private string $folder;

    private string $checkout;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-pins-'.Str::random(8);
        $this->checkout = "{$this->folder}/checkout";

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->checkout}/installer");
        File::ensureDirectoryExists("{$this->checkout}/scripts/lib");
        File::copy(base_path('scripts/lib/image-inputs.sh'), "{$this->checkout}/scripts/lib/image-inputs.sh");
        File::put("{$this->checkout}/.dockerignore", "*\n!artisan\n");
        File::put("{$this->checkout}/artisan", 'artisan');
        File::put("{$this->checkout}/installer/keep", '');

        // Downloads the list of the test, and verifies the seal as the test says.
        File::put("{$this->folder}/bin/gh", <<<'SH'
            #!/bin/sh
            echo "$*" >> "$WORLD/calls"
            if [ "$1 $2" = "release download" ]; then
                while [ "$1" != --dir ]; do shift; done
                cp "$WORLD/images.json" "$2/images.json" && : > "$2/seal.json"
                exit 0
            fi
            exit "$SEAL_EXIT"
            SH);
        chmod("{$this->folder}/bin/gh", 0755);

        $this->git('init', '--quiet');
        $this->git('add', '.');
        $this->git('-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '--quiet', '-m', 'first');

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
    }

    public function test_sealed_digests_of_these_files_are_written_into_the_checkout(): void
    {
        $this->publish($this->inputs());

        $process = $this->pin();

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $this->assertSame(
            ['inputs' => $this->inputs(), 'images' => $this->images()],
            json_decode((string) file_get_contents("{$this->checkout}/installer/images.json"), true),
        );

        $verified = Str::of((string) file_get_contents("{$this->folder}/calls"))->explode("\n")[1];

        $this->assertStringStartsWith('attestation verify ', $verified);
        $this->assertStringContainsString(
            '--signer-workflow jessegall/agent-journal/.github/workflows/images.yml',
            $verified,
        );
        $this->assertStringContainsString('--source-ref refs/heads/version-6', $verified);
        $this->assertStringContainsString('--deny-self-hosted-runners', $verified);
        $this->assertStringContainsString("--source-digest {$this->tip()}", $verified);
    }

    #[TestWith(['1', false])]
    #[TestWith(['0', true])]
    public function test_a_broken_seal_or_images_of_other_files_write_nothing(string $sealExit, bool $isOtherFiles): void
    {
        $this->publish($isOtherFiles ? str_repeat('0', 64) : $this->inputs());

        $this->assertFalse($this->pin($sealExit)->isSuccessful());
        $this->assertFileDoesNotExist("{$this->checkout}/installer/images.json");
    }

    public function test_images_built_by_other_scripts_write_nothing(): void
    {
        $built = $this->tip();

        File::ensureDirectoryExists("{$this->checkout}/.github/scripts");
        File::put("{$this->checkout}/.github/scripts/build-images.sh", 'other');
        $this->git('add', '.');
        $this->git('-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '--quiet', '-m', 'second');
        $this->publish($this->inputs(), $built);

        $this->assertFalse($this->pin()->isSuccessful());
        $this->assertFileDoesNotExist("{$this->checkout}/installer/images.json");
    }

    /**
     * @return array<string, array{amd64: string, arm64: string}>
     */
    private function images(): array
    {
        $digest = 'sha256:'.str_repeat('a', 64);
        $names = ['app', 'artifact-viewer', 'credentials', 'hooks', 'tunnel', 'web'];

        return array_fill_keys($names, ['amd64' => $digest, 'arm64' => $digest]);
    }

    private function tip(): string
    {
        $process = new Process(['git', 'rev-parse', 'HEAD'], $this->checkout);
        $process->mustRun();

        return trim($process->getOutput());
    }

    private function publish(string $inputs, string|null $commit = null): void
    {
        File::put("{$this->folder}/images.json", json_encode([
            'product' => 'journal-images',
            'version' => '1.0.0',
            'commit' => $commit ?? $this->tip(),
            'inputs' => $inputs,
            'images' => $this->images(),
        ]));
    }

    private function inputs(): string
    {
        $process = new Process([
            'sh',
            '-c',
            '. "$1"; print_image_inputs_digest "$2"',
            'sh',
            base_path('scripts/lib/image-inputs.sh'),
            $this->checkout,
        ]);
        $process->mustRun();

        return trim($process->getOutput());
    }

    private function pin(string $sealExit = '0'): Process
    {
        $process = new Process(
            ['sh', base_path('.github/scripts/pin-images.sh'), '1.0.0'],
            $this->checkout,
            [
                'PATH' => "{$this->folder}/bin:".getenv('PATH'),
                'WORLD' => $this->folder,
                'SEAL_EXIT' => $sealExit,
            ],
        );
        $process->run();

        return $process;
    }

    private function git(string ...$arguments): void
    {
        (new Process(['git', ...$arguments], $this->checkout))->mustRun();
    }
}
