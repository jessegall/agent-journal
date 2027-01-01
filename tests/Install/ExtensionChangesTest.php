<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ExtensionChanges\ChangedDoorNotes;
use Tests\Support\ExtensionChanges\ChangeList;
use Tests\Support\ExtensionChanges\SurfaceComparison;
use Tests\Support\ExtensionChanges\SurfaceReader;
use Tests\Support\ExtensionChanges\VersionFiles;

#[TestSubject('tools/extension-changes')]
final class ExtensionChangesTest extends EngineTestCase
{
    private const string API = 'Domain\\Shelves\\Contracts\\ShelvesApi';

    private const string CARD = '@domain/shelves/exports/ShelfCard.vue';

    public function test_new_requirements_and_optional_additions_are_listed_separately(): void
    {
        $before = $this->versionOfTypes([], [], 'public int $size', 'public int $count', 'public int $total', []);
        $after = $this->versionOfTypes(
            ['read' => 'public function read(): void;'],
            [
                'provide' => 'public function provide(): void;',
                'title' => 'public string $title { get; }',
            ],
            'public int $size',
            'public int $count',
            'public int $total',
            ['required: string;', 'optional?: string;'],
        );

        $list = $this->listBetween($before, $after);
        [$breaking, $added] = explode("\n## New\n", $list);

        $this->assertStringContainsString('Add `provide(): void` to your implementation of `Shelving`.', $breaking);
        $this->assertStringContainsString('Add `string $title` to your implementation of `Shelving`.', $breaking);
        $this->assertStringContainsString('Pass `required` from your page on to `ShelfCard`.', $breaking);
        $this->assertStringContainsString(self::API.'::read', $added);
        $this->assertStringContainsString(self::CARD.'::prop optional', $added);
    }

    public function test_props_selected_from_a_page_type_are_listed(): void
    {
        $before = $this->versionOfTypes([], [], 'public int $size', 'public int $count', 'public int $total', [],
            'Pick<Page, "existing">');
        $after = $this->versionOfTypes([], [], 'public int $size', 'public int $count', 'public int $total', [],
            'Pick<Page, "existing" | "composerTop"> & Partial<Pick<Page, "extra">>');

        $list = $this->listBetween($before, $after);
        [$breaking, $added] = explode("\n## New\n", $list);

        $this->assertStringContainsString('Pass `composerTop` from your page on to `ShelfCard`.', $breaking);
        $this->assertStringContainsString(self::CARD.'::prop extra', $added);
    }

    public function test_each_change_stands_under_its_heading(): void
    {
        $list = $this->listBetween(VersionFiles::fromFolder($this->version('before')), VersionFiles::fromFolder($this->version('after')));

        [$breaking, $rest] = explode("\n## New\n", $list);
        [$added, $options] = explode("\n## New options\n", $rest);
        $changed = array_keys(ChangeList::changedDoors($list));

        $this->assertEqualsCanonicalizing([
            'App\\Http\\Middleware\\OnlyOpen',
            self::API.'::close',
            self::API.'::write',
            'Domain\\Shelves\\Contracts\\ShelfOpening::label',
            'Domain\\Shelves\\Data\\ShelfData::$title',
            'Domain\\Shelves\\Data\\ShelfData::__construct',
            'Domain\\Shelves\\Dto\\PlannedShelf',
            'Domain\\Shelves\\Enums\\ShelfSize::Large',
            'Domain\\Shelves\\Events\\ShelfMade',
            self::CARD.'::prop note',
            self::CARD.'::prop shelfId',
            '@domain/shelves/exports/words.ts::export shelfWords',
        ], $changed, $list);

        $this->assertStringContainsString('  - Before: `write(string $title, list<PlannedShelf> $shelves): void`', $breaking);
        $this->assertStringContainsString('  - After: `write(string $title, list<array{title: string}> $shelves): void`', $breaking);
        $this->assertStringContainsString('  - After: `shut(string $shelfId): void`', $breaking);
        $this->assertStringContainsString('  - After: `App\\Http\\Doors\\OnlyOpen`', $breaking);
        $this->assertStringContainsString('  - After: `Domain\\Shelves\\Events\\ShelfBuilt`', $breaking);
        $this->assertStringContainsString('  - After: `add(ShelfData $data, bool $isFirst = false): void`', $options);
        $this->assertStringContainsString('12 things stop working.', $breaking);
        $this->assertStringContainsString("__construct(string \$as = 'card')", $options);
        $this->assertStringContainsString('- **Shelves** (', $breaking);
        $this->assertStringContainsString('- `@components/InnerLink.vue::prop label`', $added);
        $this->assertStringContainsString('- `'.self::API.'::count`: `count(): int`', $added);
        $this->assertStringContainsString('- `Domain\\Shelves\\Enums\\ShelfSize::Wide`', $added);
        $this->assertStringContainsString('- `Domain\\Shelves\\ShelfFilters::empty`', $added);

        foreach (['ShelfSorter', 'Clockwork', 'secret', 'Inside', 'LedgerOpening'] as $private) {
            $this->assertStringNotContainsString($private, $list);
        }
    }

    public function test_a_type_that_only_takes_more_is_no_change_and_a_result_that_gives_more_is_one(): void
    {
        $before = $this->versionOfTypes([
            'widened' => 'public function widened(int $amount): void;',
            'emptied' => 'public function emptied(string $title): void;',
            'byInterface' => 'public function byInterface(ShelfData $data): void;',
            'optional' => 'public function optional(string $title): void;',
            'listed' => "/** @param list<int> \$amounts */\n    public function listed(array \$amounts): void;",
            'givesLess' => 'public function givesLess(): int|string;',
            'another' => 'public function another(int $amount): void;',
            'narrowed' => 'public function narrowed(int|string $amount): void;',
            'givesMore' => 'public function givesMore(): int;',
            'grown' => 'public function grown(int $amount): void;',
            'otherDefault' => "public function otherDefault(string \$title = 'a'): void;",
        ], [
            'implemented' => 'public function implemented(int $amount): void;',
        ], 'public int $size', 'public readonly int|string $count', 'public readonly int $total', [
            'width?: number;',
            'name: string;',
            'size: number;',
            "mode: 'open' | 'shut';",
            'label?: string;',
            'flag: number;',
            "tone: 'open' | 'shut';",
        ]);
        $after = $this->versionOfTypes([
            'widened' => 'public function widened(int|string $amount): void;',
            'emptied' => 'public function emptied(?string $title): void;',
            'byInterface' => 'public function byInterface(ShelfNamed $data): void;',
            'optional' => "public function optional(string \$title = ''): void;",
            'listed' => "/** @param list<int|string> \$amounts */\n    public function listed(array \$amounts): void;",
            'givesLess' => 'public function givesLess(): int;',
            'another' => 'public function another(string $amount): void;',
            'narrowed' => 'public function narrowed(int $amount): void;',
            'givesMore' => 'public function givesMore(): ?int;',
            'grown' => 'public function grown(int|string $amount, bool $isFirst = false): void;',
            'otherDefault' => "public function otherDefault(string \$title = 'b'): void;",
        ], [
            'implemented' => 'public function implemented(int|string $amount): void;',
        ], 'public int|string $size', 'public readonly int $count', 'public readonly ?int $total', [
            'width?: number | `${number}%`;',
            'name: string | null;',
            'size?: number;',
            'mode: string;',
            'label: string;',
            'flag: number | boolean;',
            "tone: 'open';",
        ]);

        $list = $this->listBetween($before, $after);
        [, $options] = explode("\n## New options\n", $list);

        $this->assertEqualsCanonicalizing([
            self::API.'::another',
            self::API.'::narrowed',
            self::API.'::givesMore',
            'Domain\\Shelves\\Contracts\\Shelving::implemented',
            'Domain\\Shelves\\Data\\ShelfData::$size',
            'Domain\\Shelves\\Data\\ShelfCount::__construct',
            'Domain\\Shelves\\Data\\ShelfTotal::$total',
            self::CARD.'::prop label',
            self::CARD.'::prop flag',
            self::CARD.'::prop tone',
        ], array_keys(ChangeList::changedDoors($list)), $list);

        $this->assertStringContainsString('::grown`', $options);
        $this->assertStringContainsString('::otherDefault`', $options);
    }

    public function test_a_version_is_read_from_a_commit(): void
    {
        $folder = $this->temporaryFolder();

        File::copyDirectory($this->version('before'), $folder);
        $this->git($folder, ['init', '--quiet']);
        $this->commit($folder);
        File::deleteDirectory("{$folder}/domain");
        File::deleteDirectory("{$folder}/app");
        File::copyDirectory($this->version('after'), $folder);
        $this->commit($folder);

        $read = $this->listBetween(VersionFiles::fromCommit($folder, 'HEAD~1'), VersionFiles::fromCommit($folder, 'HEAD'));
        $fromFolders = $this->listBetween(VersionFiles::fromFolder($this->version('before')), VersionFiles::fromFolder($this->version('after')));

        $this->assertSame($fromFolders, $read);
    }

    public function test_the_check_names_a_changed_door_with_its_line_in_the_newest_list(): void
    {
        $folder = $this->temporaryFolder();
        $list = $this->listBetween(VersionFiles::fromFolder($this->version('before')), VersionFiles::fromFolder($this->version('after')));
        $line = ChangeList::changedDoors($list)[self::API.'::write'];

        File::ensureDirectoryExists("{$folder}/".ChangeList::FOLDER);
        File::put("{$folder}/".ChangeList::FOLDER.'/9.md', "# Old\n\n## Change your code\n\n- `Domain\\Old\\Gone`\n");
        File::put("{$folder}/".ChangeList::FOLDER.'/10.md', $list);

        $code = '<?php use Domain\\Shelves\\Contracts\\ShelvesApi; use Domain\\Old\\Gone; '
            .'fn (ShelvesApi $shelves) => $shelves->write("Attic", []);';

        File::put("{$folder}/Writer.php", $code);

        $this->assertSame(
            [self::API.'::write changed, see '.ChangeList::FOLDER."/10.md:{$line} (used in {$folder}/Writer.php)"],
            ChangedDoorNotes::of($folder, ["{$folder}/Writer.php"]),
        );
    }

    public function test_the_check_matches_the_receiver_and_marks_unknown_calls(): void
    {
        $folder = $this->temporaryFolder();
        $agents = 'Domain\\Agents\\Contracts\\AgentsApi::assign';
        $tasks = 'Domain\\Tasks\\Contracts\\TasksApi::assign';
        File::ensureDirectoryExists("{$folder}/".ChangeList::FOLDER);
        File::put("{$folder}/".ChangeList::FOLDER.'/10.md', "# Changes\n\n## Change your code\n\n- `{$agents}`\n- `{$tasks}`\n");
        $fixture = base_path('tests/Fixtures/ExtensionChanges/SharedMethod.php');

        $notes = ChangedDoorNotes::of($folder, [$fixture]);

        $this->assertCount(1, $notes);
        $this->assertStringContainsString($tasks.' changed', $notes[0]);

        File::put("{$folder}/Unknown.php", <<<'PHP'
            <?php
            use Domain\Agents\Contracts\AgentsApi;
            function assign($unknown): void {
                $unknown->assign();
            }
            PHP);
        $notes = ChangedDoorNotes::of($folder, ["{$folder}/Unknown.php"]);

        $this->assertCount(1, $notes);
        $this->assertStringContainsString("maybe used in {$folder}/Unknown.php:4", $notes[0]);
    }

    public function test_new_extension_contributions_name_their_reload_events(): void
    {
        $before = $this->temporaryFolder();
        $after = $this->temporaryFolder();
        File::ensureDirectoryExists("{$before}/app");
        File::put("{$before}/app/Source.php", <<<'PHP'
            <?php
            namespace App\Engine\Contracts;
            interface Source {}
            PHP);
        File::put("{$before}/app/Reader.php", <<<'PHP'
            <?php
            namespace App\Engine;
            use App\Engine\Contracts\Source;
            function read($journal) { return $journal->extensions()->implementing(Source::class); }
            PHP);
        File::copyDirectory("{$before}/app", "{$after}/app");
        File::put("{$after}/app/Added.php", <<<'PHP'
            <?php
            namespace App\Engine;
            use App\Engine\Contracts\Source;
            use App\Engine\Records\Attributes\ReloadSignal;
            #[ReloadSignal(Changed::class, ChangedAgain::class)]
            class Added implements Source {}
            #[ReloadSignal(Changed::class)]
            class Unrelated {}
            PHP);

        $reader = new SurfaceReader(base_path());
        $comparison = new SurfaceComparison($reader->read(VersionFiles::fromFolder($before)), $reader->read(VersionFiles::fromFolder($after)));
        $lines = $comparison->newContributions();

        $this->assertCount(1, $lines);
        $this->assertStringContainsString('App\\Engine\\Contracts\\Source', $lines[0]);
        $this->assertStringContainsString('App\\Engine\\Added', $lines[0]);
        $this->assertStringContainsString('App\\Engine\\Changed', $lines[0]);
        $this->assertStringContainsString('App\\Engine\\ChangedAgain', $lines[0]);
    }

    /**
     * A version with a contract of methods, a contract another domain implements, data classes and a card.
     *
     * @param  array<string, string>  $methods
     * @param  array<string, string>  $implemented
     * @param  string  $size
     * @param  string  $count
     * @param  string  $total
     * @param  list<string>  $props
     * @param  string  $propType
     * @return VersionFiles
     */
    private function versionOfTypes(
        array $methods,
        array $implemented,
        string $size,
        string $count,
        string $total,
        array $props,
        string $propType = '',
    ): VersionFiles {
        $folder = $this->temporaryFolder();
        $header = "<?php\n\nnamespace Domain\\Shelves\\%s;\n\n%s\n";
        $files = [
            'Contracts/ShelvesApi.php' => [
                'Contracts',
                "use Domain\\Shelves\\Data\\ShelfData;\n\ninterface ShelvesApi\n{\n    ".implode("\n    ", $methods)."\n}",
            ],
            'Contracts/Shelving.php' => ['Contracts', "interface Shelving\n{\n    ".implode("\n    ", $implemented)."\n}"],
            'Contracts/ShelfNamed.php' => ['Contracts', 'interface ShelfNamed {}'],
            'Data/ShelfData.php' => [
                'Data',
                "use Domain\\Shelves\\Contracts\\ShelfNamed;\n\nfinal class ShelfData implements ShelfNamed\n{\n"
                    ."    public function __construct({$size}) {}\n}",
            ],
            'Data/ShelfCount.php' => ['Data', "final class ShelfCount\n{\n    public function __construct({$count}) {}\n}"],
            'Data/ShelfTotal.php' => ['Data', "final class ShelfTotal\n{\n    {$total};\n}"],
        ];

        foreach ($files as $path => [$namespace, $code]) {
            $file = "{$folder}/domain/Shelves/src/{$path}";

            File::ensureDirectoryExists(dirname($file));
            File::put($file, sprintf($header, $namespace, $code));
        }

        File::ensureDirectoryExists("{$folder}/tests/Fixtures/Packages/example/src");
        File::put(
            "{$folder}/tests/Fixtures/Packages/example/src/LoanShelving.php",
            "<?php\n\nnamespace Domain\\Loans;\n\nabstract class LoanShelving implements \\Domain\\Shelves\\Contracts\\Shelving {}\n",
        );

        $card = "{$folder}/domain/Shelves/resources/js/exports/ShelfCard.vue";

        File::ensureDirectoryExists(dirname($card));
        $type = $propType === '' ? "{\n    ".implode("\n    ", $props)."\n}" : $propType;
        File::put($card, "<script setup lang=\"ts\">\ndefineProps<{$type}>();\n</script>\n");

        return VersionFiles::fromFolder($folder);
    }

    private function listBetween(VersionFiles $before, VersionFiles $after): string
    {
        $reader = new SurfaceReader(base_path());
        $comparison = new SurfaceComparison($reader->read($before), $reader->read($after));

        return ChangeList::write('Changes', $comparison->changes());
    }

    private function version(string $name): string
    {
        return base_path("tests/Fixtures/ExtensionChanges/{$name}");
    }

    private function temporaryFolder(): string
    {
        $folder = storage_path('framework/testing/extension-changes-'.Str::random(8));

        File::ensureDirectoryExists($folder);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }

    private function commit(string $folder): void
    {
        $this->git($folder, ['add', '--all']);
        $this->git($folder, ['-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '-m', 'Version']);
    }

    /**
     * @param  string  $folder
     * @param  list<string>  $arguments
     * @return void
     */
    private function git(string $folder, array $arguments): void
    {
        Process::path($folder)->run(['git', ...$arguments])->throw();
    }
}
