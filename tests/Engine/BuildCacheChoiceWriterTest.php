<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Updates\Console\BuildCacheChoiceWriter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildCacheChoiceWriter::class)]
final class BuildCacheChoiceWriterTest extends EngineTestCase
{
    public function test_the_choice_made_at_the_end_of_an_install_reaches_the_host_updater(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->artisan('journal:build-cache', ['choice' => 'clear'])->assertSuccessful();

        $this->assertSame('clear', trim((string) file_get_contents("{$folder}/requests/build-cache")));

        $this->artisan('journal:build-cache', ['choice' => 'keep'])->assertSuccessful();

        $this->assertSame('keep', trim((string) file_get_contents("{$folder}/requests/build-cache")));
    }
}
