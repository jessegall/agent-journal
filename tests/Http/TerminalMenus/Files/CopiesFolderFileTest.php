<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Files;

use App\Http\TerminalMenus\Files\CopiesFolderFile;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CopiesFolderFile::class)]
final class CopiesFolderFileTest extends EngineTestCase
{
    public function test_a_script_that_loads_the_file_has_the_folder_of_the_setting_in_the_home_folder(): void
    {
        config(['journal.copies_folder' => '.copies']);

        $script = $this->app->make(CopiesFolderFile::class)->contents().'printf %s "$COPIES"';

        $this->assertSame('/home/ada/.copies', Process::env(['HOME' => '/home/ada'])->run(['sh', '-c', $script])->output());
    }
}
