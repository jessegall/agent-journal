<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Texts\TextFileDisk;
use App\Engine\Texts\TextFilesMount;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(TextFilesMount::class)]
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
}
