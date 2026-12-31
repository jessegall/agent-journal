<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that writes the input of a tool in an image a plugin brings, for real in a temporary folder.
 */
#[TestSubject('domain/Plugins/resources/tool/input.sh')]
final class PluginInputScriptTest extends EngineTestCase
{
    public function test_the_command_finds_the_input_put_together_as_it_was_given(): void
    {
        $folder = sys_get_temp_dir().'/plugin-input-'.Str::random(8);
        $values = ['recipe' => "Crème \"brûlée\"\nfor 'four' \$HOME %s \\n"];
        $input = (string) json_encode($values);

        File::ensureDirectoryExists($folder);

        $script = File::get(base_path('domain/Plugins/resources/tool/lib/pieces.sh'))
            .File::get(base_path('domain/Plugins/resources/tool/input.sh'));

        $result = Process::env([
            'WORK_FOLDER' => $folder,
            'INPUT_0' => substr($input, 0, 10),
            'INPUT_1' => substr($input, 10),
        ])->run(['sh', '-c', $script, 'sh', 'cat', "{$folder}/input.json"]);

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame($values, json_decode($result->output(), true));
    }
}
