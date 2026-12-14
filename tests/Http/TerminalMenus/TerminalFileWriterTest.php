<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Console\TerminalFileWriter;

#[Tests(TerminalFileWriter::class)]
final class TerminalFileWriterTest extends EngineTestCase
{
    public function test_every_screen_made_ahead_of_time_is_committed_as_its_php_gives_it(): void
    {
        $this->artisan('terminal:files', ['--check' => true])->assertSuccessful();
    }

    public function test_the_location_screen_is_named_among_the_files(): void
    {
        $this->artisan('terminal:files', ['--paths' => true])
            ->expectsOutput('installer/menus/install-location.json')
            ->assertSuccessful();
    }
}
