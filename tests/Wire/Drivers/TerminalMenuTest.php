<?php

declare(strict_types=1);

namespace Tests\Wire\Drivers;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 12, reason: 'Each scenario exchanges several keys with a real pseudo-terminal.')]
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
        $this->assertSame(['name' => 'Orchar!', 'profile' => 'builder'], $this->values());
        $this->assertRestored($screen, 0);
    }

    public function test_tab_and_up_choose_without_changing_the_selected_row(): void
    {
        $screen = $this->drive("\t\033[B\t\033[A\t\r");

        $this->assertSame(['name' => 'Orchard', 'profile' => 'designer'], $this->values());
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

    public function test_the_linked_folder_launcher_opens_new_chat_before_registering(): void
    {
        File::put($this->folder.'/origin', "https://journal.example\n");
        File::put($this->folder.'/key', "unused-fixture-key\n");

        $menu = File::json(base_path('resources/terminal/menus/new-chat.json'));
        $title = $menu['panel']['title'];
        $screen = $this->drive("\033", 'open-chat.sh', $title);

        $this->assertStringContainsString($title, $screen);
        $this->assertStringContainsString("\033[?25h\033[?1049l", $screen);
    }

    private function drive(string $keys, string $driver = 'display.sh', string $ready = 'Choose a profile'): string
    {
        $command = [
            'sh',
            base_path(self::FIXTURE.'/drive.sh'),
            base_path(self::FIXTURE.'/'.$driver),
            $this->folder,
        ];
        $environment = ['JOURNAL_BUNDLE' => base_path('resources/terminal'), 'TERM' => 'dumb'];
        $process = new Process($command, env: $environment, timeout: 10);
        $input = fopen($this->folder.'/keys', 'r+');

        try {
            $process->start();

            if ($keys !== '') {
                $process->waitUntil(fn (string $stream, string $text) => str_contains($text, $ready));
                fwrite($input, $keys);
            }

            $process->wait();

            return $process->getOutput();
        } finally {
            fclose($input);
            $process->stop(0);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function values(): array
    {
        $values = [];

        foreach (File::lines($this->folder.'/values')->filter() as $line) {
            [$id, $json] = explode('=', $line, 2);
            $values[$id] = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        }

        return $values;
    }

    private function assertRestored(string $screen, int $status): void
    {
        $modes = file($this->folder.'/modes', FILE_IGNORE_NEW_LINES);
        $this->assertSame($modes[0], $modes[1]);
        $this->assertSame((string) $status, trim(File::get($this->folder.'/status')));
        $this->assertStringContainsString("\033[?25h\033[?1049l", $screen);
    }
}
