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
 * The list a release of the images publishes, written for real from what two builds pushed.
 */
#[TestSubject('.github/scripts/write-images-manifest.sh')]
final class WriteImagesManifestScriptTest extends EngineTestCase
{
    private const array NAMES = ['app', 'artifact-viewer', 'credentials', 'hooks', 'tunnel', 'web'];

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-manifest-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));
    }

    public function test_two_whole_builds_make_one_list_with_a_digest_for_each_image_and_type(): void
    {
        $process = $this->write($this->build('amd64', 'a'), $this->build('arm64', 'b'));

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        $list = json_decode($process->getOutput(), true);

        $this->assertSame('journal-images', $list['product']);
        $this->assertSame('1.0.0', $list['version']);
        $this->assertSame('commit', $list['commit']);
        $this->assertSame(str_repeat('c', 64), $list['inputs']);
        $this->assertSame(self::NAMES, array_keys($list['images']));
        $this->assertSame('sha256:'.str_repeat('b', 64), $list['images']['web']['arm64']);
    }

    #[TestWith(['missing image'])]
    #[TestWith(['bad digest'])]
    #[TestWith(['other inputs'])]
    #[TestWith(['same type twice'])]
    public function test_builds_that_do_not_make_one_whole_release_are_refused(string $fault): void
    {
        $arm = $this->build($fault === 'same type twice' ? 'amd64' : 'arm64', 'b');

        match ($fault) {
            'missing image' => $arm['images'] = array_slice($arm['images'], 1),
            'bad digest' => $arm['images']['web'] = 'latest',
            'other inputs' => $arm['inputs'] = str_repeat('d', 64),
            default => null,
        };

        $process = $this->write($this->build('amd64', 'a'), $arm);

        $this->assertFalse($process->isSuccessful());
        $this->assertSame('', $process->getOutput());
    }

    /**
     * @return array{arch: string, inputs: string, images: array<string, string>}
     */
    private function build(string $arch, string $mark): array
    {
        return [
            'arch' => $arch,
            'inputs' => str_repeat('c', 64),
            'images' => array_fill_keys(self::NAMES, 'sha256:'.str_repeat($mark, 64)),
        ];
    }

    /**
     * @param  array<string, mixed>  $amd
     * @param  array<string, mixed>  $arm
     */
    private function write(array $amd, array $arm): Process
    {
        File::put("{$this->folder}/amd64.json", json_encode($amd));
        File::put("{$this->folder}/arm64.json", json_encode($arm));

        $process = new Process([
            'sh',
            base_path('.github/scripts/write-images-manifest.sh'),
            '1.0.0',
            'commit',
            "{$this->folder}/amd64.json",
            "{$this->folder}/arm64.json",
        ]);
        $process->run();

        return $process;
    }
}
