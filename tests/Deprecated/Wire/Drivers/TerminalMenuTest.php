<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Drivers;

use App\Deprecated\Http\Projects\TerminalBundle;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 12, reason: 'Each scenario exchanges several keys with a real pseudo-terminal.')]
final class TerminalMenuTest extends TestCase
{
    private const string PROJECT_TOOLS = 'Project tools';

    private const string CLONED = 'Workspace cloned';

    private const string MAIN_HEAD = 'ref: refs/heads/main';

    private const string FIXTURE = 'tests/Deprecated/Fixtures/TerminalMenu';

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

    public function test_tab_and_up_choose_without_changing_the_selected_record(): void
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
        $server = $this->folder.'/.journal/journal.example';
        File::ensureDirectoryExists($server, 0700, true);
        File::put($server.'/origin', "https://journal.example\n");
        File::put($server.'/key', "unused-fixture-key\n");

        $menu = File::json(base_path('resources/terminal/menus/new-chat.json'));
        $title = $menu['panel']['title'];
        $screen = $this->drive("\033", 'open-chat.sh', $title);

        $this->assertStringContainsString($title, $screen);
        $this->assertStringContainsString("\033[?25h\033[?1049l", $screen);
    }

    public function test_the_program_menu_offers_codex_beside_claude_code(): void
    {
        $server = $this->folder.'/.journal/journal.example';
        File::ensureDirectoryExists($server, 0700, true);
        File::put($server.'/origin', "https://journal.example\n");
        File::put($server.'/key', "unused-fixture-key\n");

        $menu = File::json(base_path('resources/terminal/menus/program.json'));
        $screen = $this->drive("\033", 'open-chat.sh', $menu['panel']['title'], '');

        $this->assertStringContainsString('Codex', $screen);
        $this->assertStringContainsString(self::PROJECT_TOOLS, $screen);
        $this->assertStringContainsString($menu['panel']['title'], $screen);
    }

    public function test_project_tools_make_a_worktree_with_the_selected_environment_and_agent(): void
    {
        $this->linkProjectForTools();
        $keys = "\033[B\033[B\r\t\r\033[B\033[B\r\t\rReview\tAda\t\r";

        $screen = $this->drive($keys, 'open-chat.sh', 'Choose a program', '');

        $this->assertStringContainsString(self::PROJECT_TOOLS, $screen);
        $this->assertStringContainsString('ready ', $screen);
        $this->assertFileExists($this->folder.'/.journal/worktrees/Review/Ada/readme.txt');
    }

    public function test_project_tools_clone_a_repository_at_the_selected_revision_and_branch(): void
    {
        $this->linkProjectForTools();
        $keys = "\033[B\r\t\r{$this->folder}\t\t\tcheckout\t\r";
        $screen = $this->drive($keys, 'open-chat.sh', 'Project tools', 'tools');

        $this->assertStringContainsString(self::CLONED, $screen);
        $this->assertFileExists($this->folder.'/checkout/readme.txt');
        $this->assertStringContainsString(self::MAIN_HEAD, File::get($this->folder.'/checkout/.git/HEAD'));
    }

    #[DataProvider('pushTargets')]
    public function test_project_tools_push_a_public_repository_into_the_selected_volume(string $host): void
    {
        $this->linkProjectForTools();
        $volume = $this->folder."/server's volume";
        File::makeDirectory($volume);
        $keys = "\r\t\rhttps://example.test/workspace.git\t{$volume}\t{$host}\t\r";
        $environment = [
            'PATH' => base_path(self::FIXTURE).':'.getenv('PATH'),
            'GIT_ALLOW_PROTOCOL' => 'file',
            'JOURNAL_TEST_REPOSITORY' => $this->folder,
        ];
        $screen = $this->drive($keys, 'open-chat.sh', 'Project tools', 'tools', $environment);

        $this->assertStringContainsString('ok ', $screen);
        $this->assertFileExists($volume.'/project/readme.txt');
        $this->assertStringContainsString('/.journal/', File::get($volume.'/project/.git/info/exclude'));
        $this->assertDirectoryDoesNotExist($volume.'/.import/lock');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function pushTargets(): iterable
    {
        yield 'mounted volume' => [''];
        yield 'over SSH' => ['journal-host'];
    }

    private function linkProjectForTools(): void
    {
        $server = $this->folder.'/.journal/journal.example';
        File::ensureDirectoryExists($server, 0700, true);
        File::put($server.'/origin', "https://journal.example\n");
        File::put($server.'/key', "unused-fixture-key\n");
        File::put($this->folder.'/readme.txt', "Linked example\n");
        new Process(['git', 'init', '-q', $this->folder])->mustRun();
        new Process(['git', '-C', $this->folder, 'add', '--', 'readme.txt'])->mustRun();
        new Process([
            'git', '-C', $this->folder, '-c', 'user.name=Journal', '-c', 'user.email=journal@example.test',
            'commit', '-qm', 'Fixture',
        ])->mustRun();
    }

    /**
     * @param  array<string, string>  $extraEnvironment
     */
    private function drive(
        string $keys,
        string $driver = 'display.sh',
        string $ready = 'Choose a profile',
        string $program = 'claude',
        array $extraEnvironment = [],
    ): string {
        $command = [
            'sh',
            base_path(self::FIXTURE.'/drive.sh'),
            base_path(self::FIXTURE.'/'.$driver),
            $this->folder,
        ];
        $bundle = $this->app->make(TerminalBundle::class);
        $folder = $this->folder.'/bundle';
        File::ensureDirectoryExists($folder);
        $archive = $this->folder.'/bundle.tar';
        File::put($archive, $bundle->archiveOf($bundle->version()->digest));
        new Process(['tar', '-xf', $archive, '-C', $folder])->mustRun();
        $environment = [
            ...$extraEnvironment,
            'HOME' => $this->folder.'/home',
            'JOURNAL_BUNDLE' => $folder,
            'TERM' => 'dumb',
            'TERMINAL_MENU_PROGRAM' => $program,
        ];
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
