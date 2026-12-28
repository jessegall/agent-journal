<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Machine\Contracts\MachineFileSource;
use Domain\Projects\Files\ProjectMachineFileSource;
use Domain\Terminals\Files\TerminalBundle;
use Generator;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalBundle::class)]
final class TerminalBundleTest extends EngineTestCase
{
    private const array SCRIPT_FOLDERS = [
        'resources/terminal',
        'domain/Projects/resources/terminal',
        'domain/Terminals/resources/terminal',
        'resources/terminal-drivers',
        'app/Drivers',
    ];

    /**
     * The address of the files that say when work waits, which the web server answers without the app.
     */
    private const string WORK_SIGNAL = 'hooks/journal/terminal-work/x';

    /**
     * What a script sends a request with.
     */
    private const array SENDERS = ['curl', 'send_signed'];

    /**
     * How many lines after its sender an address may stand.
     */
    private const int SENDER_REACH = 5;

    public function test_every_address_a_terminal_or_hook_script_calls_has_a_route(): void
    {
        $addresses = $this->calledAddresses();
        $patterns = array_map($this->patternOf(...), Facades\Route::getRoutes()->getRoutes());

        $this->assertContains('terminal/sessions', $addresses);
        $this->assertContains('hooks/x', $addresses);
        $this->assertContains(self::WORK_SIGNAL, $addresses);

        foreach (array_diff($addresses, [self::WORK_SIGNAL]) as $address) {
            $this->assertTrue($this->hasRoute($patterns, $address), "No route for {$address}");
        }
    }

    public function test_a_domain_brings_the_files_of_its_folder_and_those_it_names_elsewhere(): void
    {
        $folder = sys_get_temp_dir().'/terminal-files-'.Str::random(8);

        Facades\File::ensureDirectoryExists("{$folder}/own/lib");
        Facades\File::put("{$folder}/own/lib/print-words.sh", "print_words\n");
        Facades\File::put("{$folder}/words.txt", "words\n");

        $source = $this->createStub(MachineFileSource::class);

        $source->method('terminalFolder')->willReturn("{$folder}/own");
        $source->method('sharedTerminalFiles')->willReturn(['host/words.txt' => "{$folder}/words.txt"]);

        $this->app->instance(ProjectMachineFileSource::class, $source);

        $contents = $this->app->make(TerminalBundle::class)->contents();

        $this->assertSame("print_words\n", $contents['lib/print-words.sh']);
        $this->assertSame("words\n", $contents['host/words.txt']);
        $this->assertArrayNotHasKey('lib/copy-state.sh', $contents);

        Facades\File::deleteDirectory($folder);
    }

    public function test_no_function_of_the_launcher_or_the_files_it_loads_takes_the_name_of_another(): void
    {
        $sources = $this->bundledSources();
        $launcher = Facades\File::get($sources['launcher.sh']);
        $loaded = Str::matchAll('/^\. "\$JOURNAL_BUNDLE\/(.+)"$/m', $launcher)->all();
        $names = [];

        foreach (['launcher.sh', ...$loaded] as $file) {
            $names[] = Str::matchAll('/^([a-z_]+)\(\) [{(]$/m', Facades\File::get($sources[$file]))->all();
        }

        $counts = array_count_values(array_merge(...$names));

        $this->assertArrayHasKey('run_screen', $counts);
        $this->assertSame([], array_filter($counts, static fn (int $count): bool => $count > 1));
    }

    public function test_an_installed_client_makes_the_same_digest_of_its_files_as_the_journal(): void
    {
        $bundle = $this->app->make(TerminalBundle::class);
        $client = Facades\File::name((string) tempnam(sys_get_temp_dir(), 'client'));
        $folder = sys_get_temp_dir()."/files-{$client}";

        foreach ($this->bundledSources() as $name => $path) {
            Facades\File::ensureDirectoryExists(dirname("{$folder}/{$name}"));
            Facades\File::copy($path, "{$folder}/{$name}");
        }

        Facades\File::put("{$folder}/repository", "https://example.test\n");

        $result = Facades\Process::run(['sh', '-c', '. "$0/lib/digest.sh"; print_client_digest "$0"', $folder]);

        $this->assertSame($bundle->digest(), trim($result->output()));

        Facades\File::deleteDirectory($folder);
    }

    public function test_the_preview_tool_sends_the_folders_file_list_with_its_key_out_of_sight_and_prints_the_changes(): void
    {
        $root = sys_get_temp_dir().'/tools-'.Facades\File::name((string) tempnam(sys_get_temp_dir(), 'tools'));
        $key = str_repeat('a', 64);

        Facades\File::ensureDirectoryExists("{$root}/server");
        Facades\File::ensureDirectoryExists("{$root}/project");
        Facades\File::ensureDirectoryExists("{$root}/bundle/host");

        Facades\File::put("{$root}/server/origin", "http://journal.test\n");
        Facades\File::put("{$root}/server/key", "{$key}\n");
        Facades\File::put("{$root}/project/README", "a\n");

        Facades\File::copy(
            base_path('domain/Projects/resources/file-list/list.sh'),
            "{$root}/bundle/host/file-list.sh",
        );

        Facades\File::copy(
            base_path('domain/Projects/resources/terminal/private-files'),
            "{$root}/bundle/private-files",
        );

        $this->copyTexts("{$root}/bundle");

        $environment = [
            'PATH' => base_path('domain/Terminals/tests/Support/scripts').':'.getenv('PATH'),
            'CALLS' => "{$root}/calls",
            'LIST' => "{$root}/list",
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'JOURNAL_PROJECT_ROOT' => "{$root}/project",
            'JOURNAL_BUNDLE' => "{$root}/bundle",
        ];

        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');
        $result = Facades\Process::env($environment)->run(['sh', $script, 'preview', 'send'])->throw();
        $calls = Facades\File::get("{$root}/calls");
        $list = Facades\File::get("{$root}/list");

        Facades\File::deleteDirectory($root);

        $this->assertStringContainsString(implode("\t", [
            'send',
            'changed',
            '4',
            'tracked',
            'contents',
            'README',
        ]), $result->output());

        $this->assertStringContainsString('http://journal.test/projects/transfers/01JTRANSFERAAAAAAAAAAAAAAA', $calls);
        $this->assertStringNotContainsString($key, $calls);
        $this->assertStringContainsString(implode("\t", ['head', 'none']), $list);
        $this->assertStringContainsString('README', $list);
    }

    public function test_the_start_tool_sends_the_folders_file_list_and_prints_only_the_transfer(): void
    {
        $root = sys_get_temp_dir().'/tools-'.Facades\File::name((string) tempnam(sys_get_temp_dir(), 'tools'));

        Facades\File::ensureDirectoryExists("{$root}/server");
        Facades\File::ensureDirectoryExists("{$root}/project");
        Facades\File::ensureDirectoryExists("{$root}/bundle/host");

        Facades\File::put("{$root}/server/origin", "http://journal.test\n");
        Facades\File::put("{$root}/server/key", str_repeat('a', 64)."\n");
        Facades\File::put("{$root}/project/README", "mine\n");

        Facades\File::copy(
            base_path('domain/Projects/resources/file-list/list.sh'),
            "{$root}/bundle/host/file-list.sh",
        );

        Facades\File::copy(
            base_path('domain/Projects/resources/terminal/private-files'),
            "{$root}/bundle/private-files",
        );

        $this->copyTexts("{$root}/bundle");

        $environment = [
            'PATH' => base_path('domain/Terminals/tests/Support/scripts').':'.getenv('PATH'),
            'CALLS' => "{$root}/calls",
            'LIST' => "{$root}/list",
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'JOURNAL_PROJECT_ROOT' => "{$root}/project",
            'JOURNAL_BUNDLE' => "{$root}/bundle",
        ];

        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');
        $result = Facades\Process::env($environment)->run(['sh', $script, 'start', 'get'])->throw();
        $list = Facades\File::get("{$root}/list");

        Facades\File::deleteDirectory($root);

        $this->assertSame("01JTRANSFERAAAAAAAAAAAAAAA\n", $result->output());
        $this->assertStringContainsString('README', $list);
    }

    public function test_the_send_tool_sends_the_previewed_changes_with_the_lists_digest_and_waits_until_they_arrive(): void
    {
        $root = sys_get_temp_dir().'/tools-'.Facades\File::name((string) tempnam(sys_get_temp_dir(), 'tools'));

        Facades\File::ensureDirectoryExists("{$root}/server");
        Facades\File::ensureDirectoryExists("{$root}/project");
        Facades\File::ensureDirectoryExists("{$root}/bundle/host");

        Facades\File::put("{$root}/server/origin", "http://journal.test\n");
        Facades\File::put("{$root}/server/key", str_repeat('a', 64)."\n");
        Facades\File::put("{$root}/project/README", "b\n");

        Facades\File::copy(
            base_path('domain/Projects/resources/file-list/list.sh'),
            "{$root}/bundle/host/file-list.sh",
        );

        Facades\File::copy(
            base_path('domain/Projects/resources/terminal/private-files'),
            "{$root}/bundle/private-files",
        );

        $this->copyTexts("{$root}/bundle");

        $environment = [
            'PATH' => base_path('domain/Terminals/tests/Support/scripts').':'.getenv('PATH'),
            'CALLS' => "{$root}/calls",
            'LIST' => "{$root}/list",
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'JOURNAL_PROJECT_ROOT' => "{$root}/project",
            'JOURNAL_BUNDLE' => "{$root}/bundle",
        ];

        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');

        $listed = Facades\Process::env(['FOLDER' => "{$root}/project"])->run([
            'sh',
            "{$root}/bundle/host/file-list.sh",
        ])->throw()->output();

        $result = Facades\Process::env($environment)->run([
            'sh',
            $script,
            'send',
            '01JTRANSFERAAAAAAAAAAAAAAA',
        ])->throw();

        $calls = Facades\File::get("{$root}/calls");

        Facades\File::deleteDirectory($root);

        $digest = hash('sha256', trim($listed));

        $this->assertStringContainsString("digest={$digest}", $calls);

        $this->assertStringContainsString(
            'http://journal.test/projects/transfers/01JTRANSFERAAAAAAAAAAAAAAA/files',
            $calls,
        );

        $this->assertStringContainsString('Sent.', $result->output());
    }

    public function test_the_get_tool_keeps_the_replaced_file_outside_the_project_and_puts_the_journals_version_there(): void
    {
        $root = $this->preparedToolFolder();
        $environment = $this->toolEnvironment($root, $this->identityOfReadme($root));
        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');

        Facades\Process::env($environment)->run(['sh', $script, 'get', '01JTRANSFERAAAAAAAAAAAAAAA'])->throw();

        $placed = Facades\File::get("{$root}/project/README");
        $kept = Facades\File::get("{$root}/server/kept/01JTRANSFERAAAAAAAAAAAAAAA/files/README");
        $calls = Facades\File::get("{$root}/calls");

        Facades\File::deleteDirectory($root);

        $this->assertSame("journal\n", $placed);
        $this->assertSame("mine\n", $kept);

        $this->assertStringContainsString(
            'http://journal.test/projects/transfers/01JTRANSFERAAAAAAAAAAAAAAA/done',
            $calls,
        );
    }

    public function test_the_get_tool_leaves_a_file_that_changed_since_the_preview_names_it_and_does_not_say_done(): void
    {
        $root = $this->preparedToolFolder();
        $environment = $this->toolEnvironment($root, '100644 0000000000000000000000000000000000000000');
        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');

        $result = Facades\Process::env($environment)->run(['sh', $script, 'get', '01JTRANSFERAAAAAAAAAAAAAAA']);

        $placed = Facades\File::get("{$root}/project/README");
        $left = Facades\File::get("{$root}/server/kept/01JTRANSFERAAAAAAAAAAAAAAA/left");
        $calls = Facades\File::get("{$root}/calls");

        Facades\File::deleteDirectory($root);

        $this->assertTrue($result->failed());
        $this->assertStringNotContainsString('Done.', $result->output());
        $this->assertSame("mine\n", $placed);
        $this->assertSame("README\n", $left);
        $this->assertStringContainsString("left=<{$root}/server/kept/01JTRANSFERAAAAAAAAAAAAAAA/left", $calls);
    }

    #[DataProvider('refusedPaths')]
    public function test_a_path_the_journal_names_outside_the_folders_files_is_neither_sent_nor_got(
        string $direction,
        string $path,
    ): void {
        $root = sys_get_temp_dir().'/tools-'.Facades\File::name((string) tempnam(sys_get_temp_dir(), 'tools'));

        Facades\File::ensureDirectoryExists("{$root}/server");
        Facades\File::ensureDirectoryExists("{$root}/project/.git");
        Facades\File::ensureDirectoryExists("{$root}/outside");
        Facades\File::ensureDirectoryExists("{$root}/bundle/host");

        Facades\File::put("{$root}/server/origin", "http://journal.test\n");
        Facades\File::put("{$root}/server/key", str_repeat('a', 64)."\n");
        Facades\File::put("{$root}/project/README", "mine\n");
        Facades\File::put("{$root}/project/.git/config", "mine\n");
        Facades\File::put("{$root}/outside/secret", "mine\n");

        Facades\File::link("{$root}/outside", "{$root}/project/linked");

        Facades\File::copy(
            base_path('domain/Projects/resources/file-list/list.sh'),
            "{$root}/bundle/host/file-list.sh",
        );

        Facades\File::copy(
            base_path('domain/Projects/resources/terminal/private-files'),
            "{$root}/bundle/private-files",
        );

        $this->copyTexts("{$root}/bundle");

        Facades\Process::path("{$root}/outside")->run(['tar', '-cf', "{$root}/files.tar", 'secret'])->throw();

        $environment = [
            'PATH' => base_path('domain/Terminals/tests/Support/scripts').':'.getenv('PATH'),
            'CALLS' => "{$root}/calls",
            'LIST' => "{$root}/list",
            'DIRECTION' => $direction,
            'NAMED' => $path,
            'EXPECTED' => 'none',
            'ARCHIVE_FIXTURE' => "{$root}/files.tar",
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'JOURNAL_PROJECT_ROOT' => "{$root}/project",
            'JOURNAL_BUNDLE' => "{$root}/bundle",
        ];

        $script = base_path('domain/Projects/resources/terminal/project-tools.sh');
        $result = Facades\Process::env($environment)->run(['sh', $script, $direction, '01JTRANSFERAAAAAAAAAAAAAAA']);

        $calls = Facades\File::get("{$root}/calls");
        $secret = Facades\File::get("{$root}/outside/secret");
        $config = Facades\File::get("{$root}/project/.git/config");

        Facades\File::deleteDirectory($root);

        $this->assertTrue($result->failed());
        $this->assertStringContainsString($path, $result->errorOutput());
        $this->assertStringNotContainsString('files=@', $calls);
        $this->assertStringNotContainsString('/done', $calls);
        $this->assertSame(["mine\n", "mine\n"], [$secret, $config]);
    }

    /**
     * Where each file of the bundle stands in the repository, by its name in the bundle.
     *
     * @return array<string, string>
     */
    private function bundledSources(): array
    {
        $sources = [];

        foreach (array_filter(explode("\n", $this->app->make(TerminalBundle::class)->releaseList())) as $line) {
            [$name, $source] = explode("\t", $line);

            $sources[$name] = base_path($source);
        }

        return $sources;
    }

    /**
     * Each direction with a path that leaves the folder or reaches Git's own files.
     *
     * @return Generator<string, list<string>>
     */
    public static function refusedPaths(): Generator
    {
        foreach (['send', 'get'] as $direction) {
            yield "{$direction} above the folder" => [$direction, '../outside/secret'];

            yield "{$direction} through a linked folder" => [$direction, 'linked/secret'];

            yield "{$direction} in Git" => [$direction, '.git/config'];

            yield "{$direction} in Git in capitals" => [$direction, '.GIT/config'];
        }
    }

    /**
     * The paths the scripts send requests to, with each shell variable in a path written as x.
     *
     * @return list<string>
     */
    private function calledAddresses(): array
    {
        $addresses = [];

        foreach (self::SCRIPT_FOLDERS as $folder) {
            foreach (Facades\File::allFiles(base_path($folder)) as $file) {
                if ($file->getExtension() === 'sh') {
                    array_push($addresses, ...$this->addressesIn($file->getContents()));
                }
            }
        }

        return array_values(array_unique($addresses));
    }

    /**
     * The paths a script calls on its journal's origin or its first argument after a sender.
     *
     * @param  string  $script
     * @return list<string>
     */
    private function addressesIn(string $script): array
    {
        $addresses = [];
        $lastSender = -self::SENDER_REACH - 1;
        $quotedAddress = '~"\$\{?(origin|1)\}?/([a-z][a-z0-9/$_{}%:*-]*)(?:\?[^"\r\n]*)?"~';

        foreach (explode("\n", $script) as $index => $line) {
            if (Str::contains($line, self::SENDERS)) {
                $lastSender = $index;
            }

            preg_match_all($quotedAddress, $line, $found, PREG_SET_ORDER);

            foreach ($found as [, $variable, $path]) {
                if ($variable === 'origin' || $index - $lastSender <= self::SENDER_REACH) {
                    $addresses[] = (string) preg_replace('~\$\{?\w+(?:%[^}]*)?\}?~', 'x', $path);
                }
            }
        }

        return $addresses;
    }

    /**
     * The expression a path must match to reach the route.
     */
    private function patternOf(Route $route): string
    {
        $segments = array_map($this->segmentPattern(...), explode('/', $route->uri()));

        return '~^'.implode('/', $segments).'$~';
    }

    /**
     * The expression for one segment of a route's path.
     */
    private function segmentPattern(string $segment): string
    {
        if (preg_match('~^\{.*\}$~', $segment) === 1) {
            return '[^/]+';
        }

        return preg_quote($segment, '~');
    }

    /**
     * Whether one of the routes takes the path.
     *
     * @param  list<string>  $patterns
     * @param  string  $address
     * @return bool
     */
    private function hasRoute(array $patterns, string $address): bool
    {
        return array_any($patterns, fn (string $pattern): bool => preg_match($pattern, $address) === 1);
    }

    /**
     * A temporary folder with a machine's project holding README, the journal's version of it packed, and the list script.
     */
    private function preparedToolFolder(): string
    {
        $root = sys_get_temp_dir().'/tools-'.Facades\File::name((string) tempnam(sys_get_temp_dir(), 'tools'));

        Facades\File::ensureDirectoryExists("{$root}/server");
        Facades\File::ensureDirectoryExists("{$root}/project");
        Facades\File::ensureDirectoryExists("{$root}/journal");
        Facades\File::ensureDirectoryExists("{$root}/bundle/host");

        Facades\File::put("{$root}/server/origin", "http://journal.test\n");
        Facades\File::put("{$root}/server/key", str_repeat('a', 64)."\n");
        Facades\File::put("{$root}/project/README", "mine\n");
        Facades\File::put("{$root}/journal/README", "journal\n");

        Facades\File::copy(
            base_path('domain/Projects/resources/file-list/list.sh'),
            "{$root}/bundle/host/file-list.sh",
        );

        Facades\File::copy(
            base_path('domain/Projects/resources/terminal/private-files'),
            "{$root}/bundle/private-files",
        );

        $this->copyTexts("{$root}/bundle");

        Facades\Process::path("{$root}/journal")->run(['tar', '-cf', "{$root}/files.tar", 'README'])->throw();

        return $root;
    }

    /**
     * README's mode and Git id in the machine's file list, as the preview saw it.
     */
    private function identityOfReadme(string $root): string
    {
        $listed = Facades\Process::env(['FOLDER' => "{$root}/project"])->run([
            'sh',
            "{$root}/bundle/host/file-list.sh",
        ])->throw()->output();

        $lines = explode("\n", trim($listed));
        $fields = explode("\t", end($lines));

        return "{$fields[2]} {$fields[3]}";
    }

    /**
     * What the get tool runs with: the stand-in curl, and README expected as the identity given.
     *
     * @param  string  $root
     * @param  string  $expected
     * @return array<string, string>
     */
    private function toolEnvironment(string $root, string $expected): array
    {
        return [
            'PATH' => base_path('domain/Terminals/tests/Support/scripts').':'.getenv('PATH'),
            'CALLS' => "{$root}/calls",
            'LIST' => "{$root}/list",
            'DIRECTION' => 'get',
            'EXPECTED' => $expected,
            'ARCHIVE_FIXTURE' => "{$root}/files.tar",
            'JOURNAL_SERVER_FOLDER' => "{$root}/server",
            'JOURNAL_PROJECT_ROOT' => "{$root}/project",
            'JOURNAL_BUNDLE' => "{$root}/bundle",
        ];
    }

    /**
     * Puts the texts the scripts print, and their lookup, into the bundle.
     */
    private function copyTexts(string $bundle): void
    {
        Facades\File::ensureDirectoryExists("{$bundle}/lib");

        foreach (['texts.sh', 'signed-request.sh'] as $library) {
            Facades\File::copy(base_path("resources/terminal/lib/{$library}"), "{$bundle}/lib/{$library}");
        }

        Facades\File::copy(
            base_path('domain/Projects/resources/file-transfer/private-paths.sh'),
            "{$bundle}/lib/private-paths.sh",
        );
        Facades\File::copy(
            base_path('domain/Terminals/resources/terminal/lib/digest.sh'),
            "{$bundle}/lib/digest.sh",
        );
        Facades\File::copy(base_path('resources/terminal/texts.tsv'), "{$bundle}/texts.tsv");
    }
}
