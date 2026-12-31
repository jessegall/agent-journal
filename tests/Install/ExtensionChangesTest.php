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
