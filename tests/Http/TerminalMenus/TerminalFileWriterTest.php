<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus;

use App\Http\TerminalMenus\Console\TerminalFileWriter;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalFileWriter::class)]
final class TerminalFileWriterTest extends EngineTestCase
{
    public function test_every_screen_made_ahead_of_time_is_committed_as_its_php_gives_it(): void
    {
        $this->artisan('terminal:files', ['--check' => true])->assertSuccessful();
    }

    public function test_a_screen_that_names_a_step_the_release_does_not_hold_is_refused(): void
    {
        $step = base_path('installer/steps/install-docker.sh');

        $files = new class($step) extends Filesystem
        {
            public function __construct(private readonly string $missing) {}

            #[Override]
            public function missing($path): bool
            {
                return $path === $this->missing || parent::missing($path);
            }
        };

        $this->app->instance(Filesystem::class, $files);

        $missing = __('core.terminal_menus.console.terminal_file_writer.missing', [
            'target' => 'installer/menus/install-docker.json: installer/steps/install-docker.sh',
        ]);

        $this->artisan('terminal:files', ['--check' => true])->expectsOutput($missing)->assertFailed();
    }

    public function test_the_location_screen_is_named_among_the_files(): void
    {
        $this->artisan('terminal:files', ['--paths' => true])
            ->expectsOutput('installer/menus/install-location.json')
            ->assertSuccessful();
    }
}
