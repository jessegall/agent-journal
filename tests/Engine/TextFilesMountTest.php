<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Texts\TextFileDisk;
use App\Engine\Texts\TextFilesMount;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TextFilesMount::class)]
final class TextFilesMountTest extends EngineTestCase
{
    public function test_a_container_finds_the_files_at_the_address_the_text_names_and_cannot_change_them(): void
    {
        $disk = Storage::fake(TextFileDisk::DISK);
        $start = new DriverProcessOptions($this->actor()->actorId(), 'claude', [], '/projects/scratch');

        $container = new ContainerStart('agent-image', 'agent', ['sleep']);

        [$mount] = $this->app->make(TextFilesMount::class)->extend($container, $start)->mounts;

        $this->assertSame(TextFileDisk::ADDRESS, $mount->target);
        $this->assertSame(rtrim($disk->path('.'), '/.'), $mount->source->get());
        $this->assertTrue($mount->isReadOnly);
    }

    public function test_an_agent_opens_a_file_by_its_address_and_cannot_list_the_folders_above_it(): void
    {
        $disk = Storage::fake(TextFileDisk::DISK, Config::array('filesystems.disks.'.TextFileDisk::DISK));

        File::ensureDirectoryExists($disk->path('document/one'), 0755);

        $start = new DriverProcessOptions($this->actor()->actorId(), 'claude', [], '/projects/scratch');

        $this->app->make(TextFilesMount::class)->extend(new ContainerStart('agent-image', 'agent', ['sleep']), $start);

        $disk->put('document/two/picture.png', 'x');

        $this->assertSame('0711', $this->rightsOf($disk->path('.')));
        $this->assertSame('0711', $this->rightsOf($disk->path('document')));
        $this->assertSame('0711', $this->rightsOf($disk->path('document/two')));
        $this->assertSame('0644', $this->rightsOf($disk->path('document/two/picture.png')));
    }

    /**
     * Who may do what with the file or folder, as four digits.
     */
    private function rightsOf(string $path): string
    {
        clearstatcache(true, $path);

        return File::chmod($path);
    }
}
