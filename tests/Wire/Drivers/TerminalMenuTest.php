<?php

declare(strict_types=1);

namespace Tests\Wire\Drivers;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\TestCase;

#[OverTheWire]
final class TerminalMenuTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/TerminalMenu';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-menu-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
        File::copy(base_path(self::FIXTURE.'/menu.json'), $this->folder.'/menu.json');
        File::copy(base_path(self::FIXTURE.'/state.json'), $this->folder.'/state.json');
        new Process(['mkfifo', $this->folder.'/keys'])->mustRun();
    }

    public function test_arrows_scroll_inside_the_list_and_enter_only_starts_on_the_button(): void
    {
        $screen = $this->drive("\177!\033[B\033[B\033[B \r\t\r");

        $this->assertStringContainsString('Builder', $screen);
        $this->assertStringNotContainsString("\033[38;5;", $screen);
        $this->assertSame("name=\"Orchar!\"\nprofile=\"builder\"\n", File::get($this->folder.'/values'));
        $this->assertRestored($screen, 0);
    }

    public function test_tab_and_up_choose_without_changing_the_selected_row(): void
    {
        $screen = $this->drive("\t\033[B\t\033[A\t\r");

        $this->assertSame("name=\"Orchard\"\nprofile=\"designer\"\n", File::get($this->folder.'/values'));
        $this->assertRestored($screen, 0);
    }

    public function test_a_lone_escape_cancels_and_restores_the_terminal(): void
    {
        $screen = $this->drive("\033");

        $this->assertSame('', File::get($this->folder.'/values'));
        $this->assertRestored($screen, 1);
    }

    public function test_interrupt_restores_the_terminal(): void
    {
        $screen = $this->drive("\003");

        $this->assertSame('', File::get($this->folder.'/values'));
        $this->assertRestored($screen, 130);
    }

    public function test_a_render_failure_restores_the_terminal(): void
    {
        File::put($this->folder.'/menu.json', 'invalid');

        $this->assertRestored($this->drive(''), 1);
    }

    private function drive(string $keys): string
    {
        $command = [
            'sh',
            base_path(self::FIXTURE.'/drive.sh'),
            base_path(self::FIXTURE.'/display.sh'),
            $this->folder,
        ];
        $environment = ['JOURNAL_BUNDLE' => base_path('resources/terminal'), 'TERM' => 'dumb'];
        $process = new Process($command, env: $environment, timeout: 10);
        $input = fopen($this->folder.'/keys', 'r+');

        try {
            $process->start();

            if ($keys !== '') {
                $process->waitUntil(fn (string $stream, string $text) => str_contains($text, 'Choose a profile'));
                fwrite($input, $keys);
            }

            $process->wait();

            return $process->getOutput();
        } finally {
            fclose($input);
            $process->stop(0);
        }
    }

    private function assertRestored(string $screen, int $status): void
    {
        $modes = file($this->folder.'/modes', FILE_IGNORE_NEW_LINES);
        $this->assertSame($modes[0], $modes[1]);
        $this->assertSame((string) $status, trim(File::get($this->folder.'/status')));
        $this->assertStringContainsString("\033[?25h\033[?1049l", $screen);
    }
}
