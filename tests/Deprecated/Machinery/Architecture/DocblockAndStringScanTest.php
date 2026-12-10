<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\DocblockScan;
use Tests\Architecture\Support\DocblockTagInvalid;
use Tests\Architecture\Support\NameType;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\StringScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DocblockAndStringScanTest extends TestCase
{
    private const string STRING_ONLY_SENTENCE = 'your tasks are done';

    private const string CHAT = 'Tests\Fixtures\Names\Chat';

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function docblockTypes(): iterable
    {
        yield 'template of' => ['Message', 14];
        yield 'property' => ['Notifier', 16];
        yield 'method' => ['Message', 18];
        yield 'generic var' => ['Message', 23];
        yield 'array shape param' => ['Message', 28];
        yield 'union return' => ['Notifier', 29];
        yield 'throws' => ['ChatFailed', 31];
        yield 'var before a statement' => ['Message', 44];
        yield 'fully written return' => ['Message', 52];
    }

    #[DataProvider('docblockTypes')]
    public function test_it_finds_each_docblock_type(string $chatName, int $line): void
    {
        $file = $this->fixture('DocblockType');

        $needle = new NameUse($file->path, $line, self::CHAT.'\\'.$chatName, NameType::Type);
        $haystack = DocblockScan::of($file);
        $this->assertContainsEquals(
            $needle,
            $haystack,
        );
    }

    public function test_built_in_docblock_types_are_no_names(): void
    {
        $names = array_map(fn (NameUse $use) => $use->name, DocblockScan::of($this->fixture('DocblockType')));

        $this->assertNotContains('Tests\Fixtures\Names\Plans\int', $names);
        $this->assertNotContains('Tests\Fixtures\Names\Plans\list', $names);
    }

    public function test_a_docblock_tag_that_cannot_be_parsed_is_named(): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('docblock_', true).'.php';
        file_put_contents($path, <<<'TEXT'
        <?php

        /**
         * @param  array<
         */
        function broken(array $values): void {}

        TEXT);

        try {
            $this->expectExceptionObject(DocblockTagInvalid::for($path, 4, '@param'));

            DocblockScan::of(ParsedFile::fromPath($path));
        } finally {
            unlink($path);
        }
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function stringNames(): iterable
    {
        yield 'heredoc' => [self::CHAT.'\Message', 14];
        yield 'literal' => [self::CHAT.'\Message', 19];
        yield 'literal with a leading backslash' => [self::CHAT.'\Message', 20];
        yield 'concatenation' => [self::CHAT.'\\', 21];
        yield 'concatenation with a leading backslash' => [self::CHAT.'\\', 22];
        yield 'interpolation' => [self::CHAT.'\\', 23];
        yield 'interpolation with a leading backslash' => [self::CHAT.'\\', 24];
        yield 'app() with a class name' => [self::CHAT.'\Message', 32];
        yield 'resolve() with a class name' => [self::CHAT.'\Message', 34];
    }

    #[DataProvider('stringNames')]
    public function test_it_finds_each_string_that_names_project_code(string $name, int $line): void
    {
        $file = $this->fixture('StringName');

        $needle = new NameUse($file->path, $line, $name, NameType::String);
        $haystack = StringScan::of($file, $this->roots());
        $this->assertContainsEquals(
            $needle,
            $haystack,
        );
    }

    public function test_a_sentence_is_no_name(): void
    {
        $names = array_map(
            fn (NameUse $use) => $use->name,
            StringScan::of($this->fixture('StringName'), $this->roots()),
        );

        $this->assertNotContains(self::STRING_ONLY_SENTENCE, $names);
        $this->assertCount(9, $names);
    }

    public function test_the_project_roots_come_from_composer(): void
    {
        $namespaces = $this->roots()->namespaces;
        $foldersMatching = DomainFileReader::foldersMatching(dirname(__DIR__, 2).'/domain/*');
        $domains = array_map(
            fn (string $package) => 'Domain\\'.basename($package).'\\',
            $foldersMatching,
        );

        foreach (['App\\', 'Tests\\', 'Database\\Factories\\', ...$domains] as $root) {
            $this->assertContains($root, $namespaces);
        }
    }

    private function fixture(string $name): ParsedFile
    {
        return ParsedFile::fromPath(dirname(__DIR__)."/Fixtures/Names/Plans/{$name}.php");
    }

    private function roots(): ProjectRootList
    {
        return ProjectRootList::fromComposer(dirname(__DIR__, 2).'/composer.json');
    }
}
