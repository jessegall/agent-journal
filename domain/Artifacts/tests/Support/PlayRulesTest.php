<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Support\PlayRules;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlayRules::class)]
final class PlayRulesTest extends EngineTestCase
{
    public function test_a_change_of_how_a_design_is_played_gives_another_number(): void
    {
        $root = sys_get_temp_dir().'/play-rules-'.bin2hex(random_bytes(6));

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($root));

        foreach (['src/Still/A.php', 'resources/still/play.js', 'still.Dockerfile'] as $file) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));

            File::put($root.'/'.$file, 'as it was');
        }

        $number = static function () use ($root): string {
            $files = new Filesystem();

            return new PlayRules(new StillRules($files, $root, $root.'/record'), $files, $root)->number();
        };

        $before = $number();

        File::put($root.'/resources/still/play.js', 'as it wes');

        $this->assertNotSame($before, $number());
    }
}
