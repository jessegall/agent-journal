<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Support\StillRules;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StillRules::class)]
final class StillRulesTest extends EngineTestCase
{
    public function test_one_changed_byte_gives_another_number(): void
    {
        $root = sys_get_temp_dir().'/still-rules-'.bin2hex(random_bytes(6));

        foreach (['src/Still/A.php', 'resources/still/write.sh', 'still.Dockerfile'] as $file) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));

            File::put($root.'/'.$file, 'as it was');
        }

        $before = new StillRules(new Filesystem(), $root)->number();

        File::put($root.'/src/Still/A.php', 'as it wes');

        $after = new StillRules(new Filesystem(), $root)->number();

        File::deleteDirectory($root);

        $this->assertNotSame($before, $after);
    }
}
