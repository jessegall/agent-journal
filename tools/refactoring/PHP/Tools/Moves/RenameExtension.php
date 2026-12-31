<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Domains\ExtensionRoot;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Reading\ExtensionReader;
use App\Engine\Options\Option;
use DateTimeImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use RuntimeException;
use Tests\Architecture\Engine\PackageFixtureRun;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\ExtensionRenameRefused;
use Tools\Refactoring\PHP\Support\ExtensionNameForms;
use Tools\Refactoring\PHP\Support\NamesItsPackage;
use Tools\Refactoring\PHP\Support\PackageManifest;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Gives an extension another name everywhere its name is written: the classes and namespace, the texts and their keys,
 * tables, routes, icons and tool names, composer.json, the frontend and the file names. What it does not dare to change
 * it lists. Its migrations stay as journals ran them, and a new one renames its tables, unless the extension was never
 * installed anywhere:
 *
 *   php tools/refactor rename-extension acme/test-lib acme/test-library [--never-installed]
 *
 * Given two roots instead, such as TestLibrary and Acme\TestLibrary, only the namespace changes:
 *
 *   php tools/refactor rename-extension TestLibrary 'Acme\TestLibrary' --package-folder=../test-library
 */
final class RenameExtension extends RefactorTool implements ArgumentReceiver, NamesItsPackage
{
    /**
     * The folder of an extension's tests or of those of one of its domains, whose texts for people stay as written.
     */
    private const string TESTS = '~^(?:domain/[^/]+/)?tests/~';

    /**
     * The ends of the files of the frontend, whose imports follow when they move.
     */
    private const array FRONTEND = ['.vue', '.ts'];

    /**
     * The folder of an extension's migrations.
     */
    private const string MIGRATIONS = 'database/migrations/';

    /**
     * The migrations of an extension or of one of its domains.
     */
    private const string MIGRATION_PATH = '~^(?:domain/[^/]+/)?database/migrations/~';

    /**
     * The option that says no journal holds data of the extension, so its migrations are rewritten.
     */
    private const string NEVER_INSTALLED = '--never-installed';

    /**
     * The length of the date and time a migration's file name starts with.
     */
    private const int MIGRATION_TIME_LENGTH = 17;

    /**
     * The facts of the extension before the rename.
     */
    private ExtensionFacts $facts;

    /**
     * What the run saw and did not change, one line for each place.
     *
     * @var list<string>
     */
    public private(set) array $left = [];

    /**
     * The line that reports each name in the code that stays, once for each, by the name.
     *
     * @var array<string, string>
     */
    private array $names = [];

    /**
     * The names before and after; of two roots they are read from the extension's composer.json.
     */
    private ExtensionName $old;

    private ExtensionName $new;

    /**
     * @param  list<string>  $written  the two package names, or the old and the new root
     * @param  bool  $isNeverInstalled
     */
    public function __construct(private readonly array $written, private readonly bool $isNeverInstalled = false) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $written = self::namesIn($arguments);

        if (self::isOfRoots($written)) {
            [$old, $new] = array_map(ExtensionRoot::of(...), $written);

            if ($old->name !== $new->name) {
                throw ExtensionRenameRefused::otherName($written[0], $written[1]);
            }
        } else {
            array_map(self::nameOf(...), $written);
        }

        return new self($written, in_array(self::NEVER_INSTALLED, $arguments, true));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function packageNamedIn(array $arguments): Option
    {
        $written = self::namesIn($arguments);

        return Option::when(! self::isOfRoots($written), static fn (): string => $written[0]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameExtension(...),
            $this->leaveFormerRoot(...),
            $this->readFacts(...),
            $this->moveClasses(...),
            $this->renameCode(...),
            $this->renameTexts(...),
            $this->moveFiles(...),
            $this->writeTableMigration(...),
            $this->report(...),
        ];
    }

    /**
     * Reads the names before and after, with the root composer.json declares for the extension.
     */
    private function nameExtension(CodebaseTree $tree): void
    {
        if (! $tree->isPackage()) {
            throw ExtensionRenameRefused::onProject();
        }

        $composer = json_decode($tree->textFile($tree->root().'/composer.json')->committedCode(), true, flags: JSON_THROW_ON_ERROR);
        $namespaces = array_keys($composer['autoload']['psr-4'] ?? []);

        if (self::isOfRoots($this->written)) {
            [$old, $new] = array_map(ExtensionRoot::of(...), $this->written);
            $declared = $composer['name'] ?? throw ExtensionRenameRefused::noPackageName($tree->root());
            $package = self::nameOf($declared);

            $this->old = $package->declaring($namespaces);
            $this->new = $package->declaring([$new->namespace]);

            if ($this->old->bundleNamespace() !== $old->namespace) {
                throw ExtensionRenameRefused::rootNotDeclared($old->namespace);
            }

            if ($this->new->bundleNamespace() !== $new->namespace) {
                throw ExtensionRenameRefused::otherName($old->namespace, $new->namespace);
            }

            return;
        }

        $this->old = self::nameOf($this->written[0])->declaring($namespaces);
        $this->new = self::nameOf($this->written[1])->byMakerOf($this->old);
    }

    /**
     * Takes a package whose namespaces start with Extension\<Name>\ to <Name>\, before anything reads it.
     */
    private function leaveFormerRoot(CodebaseTree $tree): void
    {
        $root = $this->old->bundleNamespace();
        $forms = ExtensionNameForms::between($this->old, $this->old);

        $this->moveNamespaces($tree, ["Extension\\{$root}" => $root], $forms);
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function readFacts(CodebaseTree $tree): void
    {
        $files = [];

        foreach (DomainFileReader::extensionFiles($tree->root()) as $path) {
            foreach ($tree->codeOf($path) as $code) {
                $files[$this->relative($tree, $path)] = $code;
            }
        }

        $this->facts = new ExtensionReader()->read($files)->facts;
    }

    /**
     * Moves every class to the new namespace, under the new name where its own name holds the old one.
     */
    private function moveClasses(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);
        $namespaces = array_combine($this->old->namespaces(), $this->new->namespaces());

        $this->moveNamespaces($tree, $namespaces, $forms);
    }

    /**
     * Moves the classes of each namespace to its new one, with what composer.json declares for them.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, string>  $namespaces  the new namespace by the old one
     * @param  ExtensionNameForms  $forms  how a name that holds the old name is written under the new one
     */
    private function moveNamespaces(CodebaseTree $tree, array $namespaces, ExtensionNameForms $forms): void
    {
        $declared = [];
        $moves = [];

        foreach ($namespaces as $from => $to) {
            foreach (PackageManifest::of($tree)->declaredStartingWith($from) as $prefix => $folder) {
                $renamed = $to.substr($prefix, strlen($from));

                PackageManifest::of($tree)->declare($renamed, $folder);
                PackageManifest::of($tree)->declareTestsAsFor($prefix, $renamed);

                $declared[$prefix] = $renamed;
            }

            // Classes moved to the new namespace earlier may still hold the old name in their own.
            foreach ([$from, $to] as $namespace) {
                foreach (ClassMover::declaredUnder($tree, rtrim($namespace, '\\')) as $class) {
                    foreach (Option::fromValue($class->namespacedName?->toString()) as $name) {
                        if (str_starts_with($name, $namespace) && $tree->classDeclaration($name) !== null) {
                            $moves[$name] = $to.$forms->renamed(substr($name, strlen($namespace)));
                        }
                    }
                }
            }
        }

        $moves = array_filter($moves, static fn (string $new, string $old): bool => $new !== $old, ARRAY_FILTER_USE_BOTH);

        new MoveClassesStep($moves, $tree->root(), $namespaces)($tree);

        foreach ($declared as $prefix => $renamed) {
            if ($prefix !== $renamed) {
                PackageManifest::of($tree)->forgetNamespace($prefix);
            }
        }
    }

    /**
     * Renames what the PHP writes in strings and comments, and notes the names of methods and variables that stay.
     */
    private function renameCode(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);

        foreach ($this->phpFiles($tree) as $file) {
            $path = $this->relative($tree, $file->path);
            $isTest = preg_match(self::TESTS, $path) === 1;

            if ($this->isKept($path)) {
                continue;
            }

            foreach ($file->find(static fn (Node $node): bool => true) as $node) {
                $this->renameNode($file, $node, $forms, $isTest);
            }
        }
    }

    /**
     * @param  TreeFile  $file
     * @param  Node  $node
     * @param  ExtensionNameForms  $forms
     * @param  bool  $isTest
     * @return void
     */
    private function renameNode(TreeFile $file, Node $node, ExtensionNameForms $forms, bool $isTest): void
    {
        if ($node instanceof String_) {
            $this->renameString($file, $node, $forms, $isTest);
        }

        if ($node instanceof InterpolatedString) {
            $this->renameInterpolated($file, $node, $forms, $isTest);
        }

        if (($node instanceof Identifier || $node instanceof Variable) && is_string($node->name) && $forms->isNamedIn($node->name)) {
            $this->names[$node->name] ??= "{$file->path}:{$node->getStartLine()} a name in the code: {$node->name}";
        }

        $this->renameComments($file, $node, $forms, $isTest);
    }

    /**
     * @param  TreeFile  $file
     * @param  String_  $string
     * @param  ExtensionNameForms  $forms
     * @param  bool  $isTest
     * @return void
     */
    private function renameString(TreeFile $file, String_ $string, ExtensionNameForms $forms, bool $isTest): void
    {
        $this->noteLeft($file->path, $string->getStartLine(), $forms->left($string->value, $isTest));

        $renamed = $forms->renamed($string->value, $isTest);

        if ($renamed !== $string->value) {
            $string->value = $renamed;

            $string->setAttribute('rawValue', null);

            $file->markChanged();
        }
    }

    /**
     * Puts a new string in the place of one whose text between its values changes, as the printer cannot keep a part.
     */
    private function renameInterpolated(TreeFile $file, InterpolatedString $string, ExtensionNameForms $forms, bool $isTest): void
    {
        $parts = [];
        $isRenamed = false;

        foreach ($string->parts as $part) {
            if (! $part instanceof InterpolatedStringPart) {
                $parts[] = $part;

                continue;
            }

            $this->noteLeft($file->path, $string->getStartLine(), $forms->left($part->value, $isTest));

            $renamed = $forms->renamed($part->value, $isTest);
            $isRenamed = $isRenamed || $renamed !== $part->value;

            $parts[] = new InterpolatedStringPart($renamed);
        }

        if ($isRenamed) {
            $file->replace($string, new InterpolatedString($parts, ['kind' => $string->getAttribute('kind')]));
        }
    }

    /**
     * @param  TreeFile  $file
     * @param  Node  $node
     * @param  ExtensionNameForms  $forms
     * @param  bool  $isTest
     * @return void
     */
    private function renameComments(TreeFile $file, Node $node, ExtensionNameForms $forms, bool $isTest): void
    {
        $comments = $node->getComments();
        $renamed = [];

        foreach ($comments as $comment) {
            $this->noteLeft($file->path, $comment->getStartLine(), $forms->left($comment->getText(), $isTest));

            $text = $forms->renamed($comment->getText(), $isTest);

            $renamed[] = $text === $comment->getText() ? $comment : self::commentLike($comment, $text);
        }

        if ($renamed !== $comments) {
            $node->setAttribute('comments', $renamed);

            $file->markChanged();
        }
    }

    /**
     * @param  Comment  $comment
     * @param  string  $text
     * @return Comment
     */
    private static function commentLike(Comment $comment, string $text): Comment
    {
        $location = [$comment->getStartLine(), $comment->getStartFilePos(), $comment->getStartTokenPos()];

        if ($comment instanceof Doc) {
            return new Doc($text, ...$location);
        }

        return new Comment($text, ...$location);
    }

    /**
     * Renames what the other files of the extension write, such as composer.json, README.md and the frontend.
     */
    private function renameTexts(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);
        $oldRoot = str_replace('\\', '\\\\', $this->old->bundleNamespace());
        $newRoot = str_replace('\\', '\\\\', $this->new->bundleNamespace());

        foreach ($tree->packageTextFiles() as $file) {
            if ($file->isDeleted()) {
                continue;
            }

            $path = $this->relative($tree, $file->path);
            $isTest = preg_match(self::TESTS, $path) === 1 || str_ends_with($path, '.test.ts');
            $code = $file->committedCode();

            $this->noteLeft($file->path, 1, $forms->left($code, $isTest));

            $renamed = $forms->renamed($code, $isTest);

            $file->rewriteText(str_replace('"'.$oldRoot, '"'.$newRoot, $renamed));
        }
    }

    /**
     * Renames each file and folder whose path holds the old name, and the imports of the frontend with them.
     */
    private function moveFiles(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);
        $php = [];

        foreach ($this->phpFiles($tree) as $file) {
            $php[$file->readPath] = $file;
        }

        $moves = [];
        $others = [];

        foreach (DomainFileReader::extensionFiles($tree->root()) as $read) {
            $file = $php[$read] ?? $tree->textFile($read);
            $path = $this->relative($tree, $file->path);
            $renamed = $forms->renamed($path);

            if ($forms->isNamedIn($renamed)) {
                $this->left[] = "{$renamed} a name of a file or folder";
            }

            if ($renamed === $path || $file->isDeleted() || $this->isKept($path)) {
                continue;
            }

            if (isset($php[$read])) {
                $file->moveTo("{$tree->root()}/{$renamed}");
            } elseif (array_any(self::FRONTEND, static fn (string $end): bool => str_ends_with($path, $end))) {
                $moves[$path] = $renamed;
            } else {
                $others[$renamed] = $file;
            }
        }

        $oldModule = '@generated/types/'.strtolower($this->old->studly());
        $newModule = '@generated/types/'.strtolower($this->new->studly());

        new MoveFrontend($moves, $tree->root(), [$oldModule => $newModule])->moveFiles($tree);

        foreach ($others as $renamed => $file) {
            $tree->textFile("{$tree->root()}/{$renamed}")->rewriteText($file->committedCode());

            $file->delete();
        }
    }

    /**
     * Whether the file stays as it is: a migration a journal may have run.
     */
    private function isKept(string $path): bool
    {
        return ! $this->isNeverInstalled && preg_match(self::MIGRATION_PATH, $path) === 1;
    }

    /**
     * Writes the migration that renames the tables a journal already has, after the newest one of the extension.
     */
    private function writeTableMigration(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);
        $tables = [];

        foreach ($this->facts->tables as $table) {
            $renamed = $forms->renamed($table);

            if ($renamed !== $table) {
                $tables[] = "        '{$table}' => '{$renamed}',";
            }
        }

        if ($this->isNeverInstalled || $tables === []) {
            return;
        }

        $newest = substr((string) max($this->facts->migrations), 0, self::MIGRATION_TIME_LENGTH);

        $time = Option::fromValue(DateTimeImmutable::createFromFormat('Y_m_d_His', $newest) ?: null)
            ->getOrThrow(ExtensionRenameRefused::migrationUndated($newest))
            ->modify('+1 second')
            ->format('Y_m_d_His');

        $name = Str::snake($this->new->studly());
        $code = str_replace('{tables}', implode("\n", $tables), self::tableMigration());

        $folder = $this->migrationFolderOf($tree, (string) max($this->facts->migrations));

        $tree->textFile("{$tree->root()}/{$folder}{$time}_rename_{$name}_tables.php")->rewriteText($code);
    }

    /**
     * The folder of the migration of that name, from the root of the extension.
     */
    private function migrationFolderOf(CodebaseTree $tree, string $migration): string
    {
        foreach (DomainFileReader::extensionFiles($tree->root()) as $path) {
            if (str_ends_with($path, "/{$migration}.php")) {
                return dirname($this->relative($tree, $path)).'/';
            }
        }

        return self::MIGRATIONS;
    }

    /**
     * The code of the migration, with a place for the tables.
     */
    private static function tableMigration(): string
    {
        return <<<'PHP'
            <?php

            declare(strict_types=1);

            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\DB;
            use Illuminate\Support\Facades\Schema;

            /**
             * Gives the tables, their indexes and foreign keys the new name of the extension, and keeps their rows.
             */
            return new class extends Migration
            {
                private const array TABLES = [
            {tables}
                ];

                public function up(): void
                {
                    foreach (self::TABLES as $old => $new) {
                        $this->rename($old, $new);
                    }
                }

                public function down(): void
                {
                    foreach (self::TABLES as $old => $new) {
                        $this->rename($new, $old);
                    }
                }

                private function rename(string $from, string $to): void
                {
                    Schema::rename($from, $to);

                    foreach (Schema::getForeignKeys($to) as $key) {
                        if (str_starts_with($key['name'], "{$from}_")) {
                            $name = $to.substr($key['name'], strlen($from));

                            DB::statement("alter table \"{$to}\" rename constraint \"{$key['name']}\" to \"{$name}\"");
                        }
                    }

                    foreach (Schema::getIndexes($to) as $index) {
                        if (str_starts_with($index['name'], "{$from}_")) {
                            $name = $to.substr($index['name'], strlen($from));

                            Schema::table($to, static fn (Blueprint $table) => $table->renameIndex($index['name'], $name));
                        }
                    }
                }
            };

            PHP;
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function report(CodebaseTree $tree): void
    {
        $forms = ExtensionNameForms::between($this->old, $this->new);

        $stored = [
            'record type' => $this->facts->recordTypes,
            'setting' => $this->facts->settings,
        ];

        foreach ($this->isNeverInstalled ? [] : $stored as $what => $names) {
            foreach ($names as $name) {
                if ($forms->renamed($name) !== $name) {
                    $this->left[] = "stored in rows: {$what} {$name} is now {$forms->renamed($name)}, and rows keep the old one";
                }
            }
        }

        $found = [...$this->left, ...array_values($this->names)];

        $this->left = array_values(array_unique(array_map(static fn (string $line): string => Str::remove("{$tree->root()}/", $line), $found)));

        $count = count($this->left);

        $lines = array_map(static fn (string $line): string => "  {$line}\n", $this->left);

        fwrite(STDERR, "Left as it is ({$count} places):\n".implode($lines));
    }

    /**
     * @param  string  $path
     * @param  int  $line
     * @param  list<array{int, string}>  $places  each with its line within the node or file, and why it stays
     */
    private function noteLeft(string $path, int $line, array $places): void
    {
        foreach ($places as [$offset, $why]) {
            $at = $line + $offset - 1;

            $this->left[] = "{$path}:{$at} {$why}";
        }
    }

    /**
     * Every PHP file of the extension, its generated ones included.
     *
     * @param  CodebaseTree  $tree
     * @return iterable<TreeFile>
     */
    #[AllowsEveryFile('a rename reaches any file that spells a name of the extension')]
    private function phpFiles(CodebaseTree $tree): iterable
    {
        foreach ($tree->files() as $file) {
            if (str_ends_with($file->readPath, '.php') && ! $file->isDeleted()) {
                yield $file;
            }
        }

        foreach ($tree->generatedFiles() as $file) {
            yield $file;
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $path
     * @return string
     */
    private function relative(CodebaseTree $tree, string $path): string
    {
        return substr($path, strlen($tree->root()) + 1);
    }

    /**
     * @param  list<string>  $arguments
     * @return array{string, string}
     */
    private static function namesIn(array $arguments): array
    {
        $names = array_values(array_filter($arguments, static fn (string $argument): bool => ! str_starts_with($argument, '--')));

        if (count($names) !== 2) {
            throw ExtensionRenameRefused::namesMissing();
        }

        return [$names[0], $names[1]];
    }

    /**
     * Whether the two words are namespace roots: a package name has a slash, a root none.
     *
     * @param  array{string, string}  $written
     * @return bool
     */
    private static function isOfRoots(array $written): bool
    {
        return ! str_contains($written[0], '/') && ! str_contains($written[1], '/');
    }

    /**
     * @param  string  $package
     * @return ExtensionName
     */
    private static function nameOf(string $package): ExtensionName
    {
        return ExtensionName::of($package)->getOrThrow(ExtensionRenameRefused::noPackageName($package));
    }

    // ----------[ Tests ]----------

    /**
     * The example extension renamed whole: the copy reads with the same facts under the new name.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string EXAMPLE = 'tests/Fixtures/Packages/test-extension';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    ToolFixtureCase::onPackage(
                        'every writing of the name changes, a short form and a text in a test are left',
                        RenameExtension::fromArguments(['acme/box-org', 'acme/box-organization']),
                        'tests/Fixtures/RefactorTools/RenameExtension',
                    ),
                    ToolFixtureCase::onPackage(
                        'an extension under the former Extension\\ root comes to stand under its own name',
                        RenameExtension::fromArguments(['acme/library', 'acme/library']),
                        'tests/Fixtures/RefactorTools/BundleRoot',
                    ),
                    ToolFixtureCase::onPackage(
                        'an extension of several domains changes its namespaces, classes and each domain\'s files',
                        RenameExtension::fromArguments(['acme/library', 'acme/archive']),
                        'tests/Fixtures/RefactorTools/BundleRename',
                    ),
                    ToolFixtureCase::onPackage(
                        'two classes of one short name and an imported namespace follow the new root',
                        RenameExtension::fromArguments(['acme/library', 'acme/archive']),
                        'tests/Fixtures/RefactorTools/Namesakes',
                    ),
                    ToolFixtureCase::onPackage(
                        'a root of one part takes a maker: classes, strings, composer.json and texts, and no name in the journal',
                        RenameExtension::fromArguments(['Library', 'Acme\\Library']),
                        'tests/Fixtures/RefactorTools/MakerRoot',
                    ),
                    ToolFixtureCase::onPackage(
                        'a rename of a package keeps the maker of its root',
                        RenameExtension::fromArguments(['acme/library', 'acme/archive']),
                        'tests/Fixtures/RefactorTools/MakerRename',
                    ),
                ];
            }

            public function test_the_example_extension_renamed_whole_reads_with_the_same_facts_under_the_new_name(): void
            {
                $tool = RenameExtension::fromArguments([
                    'journal/test-extension',
                    'journal/test-notebook',
                    '--never-installed',
                ]);

                $before = PackageFixtureRun::contentsOf(base_path(self::EXAMPLE));
                $after = PackageFixtureRun::of($tool, base_path(self::EXAMPLE), app());

                $forms = ExtensionNameForms::between(
                    ExtensionName::of('journal/test-extension')->getOrThrow(new RuntimeException()),
                    ExtensionName::of('journal/test-notebook')->getOrThrow(new RuntimeException()),
                );

                $reader = new ExtensionReader();
                $old = $reader->read($before);
                $new = $reader->read($after);

                $this->assertSame([], $new->refusals);
                $this->assertSame($old->requirements, $new->requirements);
                $this->assertEquals($forms->renamed((string) json_encode($old->facts)), (string) json_encode($new->facts));
                $this->assertArrayHasKey('lang/en/test_notebook.php', $after);
                $this->assertArrayHasKey('src/TestNotebookDomain.php', $after);
                $this->assertArrayNotHasKey('lang/en/test_extension.php', $after);
                $this->assertStringContainsString("Schema::create('test_notebook_notes'", $after['database/migrations/2027_01_10_100000_create_test_notebook_notes_table.php']);
            }

            public function test_an_installed_extension_gets_a_migration_that_renames_its_tables_and_indexes(): void
            {
                $tool = RenameExtension::fromArguments(['acme/box-org', 'acme/box-organization']);
                $after = PackageFixtureRun::of($tool, base_path('tests/Fixtures/RefactorTools/RenameExtension/before'), app());
                $written = array_find_key($after, static fn (string $code, string $path): bool => str_contains($path, '_rename_box_organization_tables'));
                $file = (string) tempnam(sys_get_temp_dir(), 'rename');

                file_put_contents($file, $after[(string) $written]);

                try {
                    (require base_path('tests/Fixtures/RefactorTools/RenameExtension/before/database/migrations/2027_01_01_000000_create_box_org_teams_table.php'))->up();
                    (require $file)->up();

                    $this->assertTrue(Schema::hasTable('box_organization_teams'));
                    $this->assertTrue(Schema::hasIndex('box_organization_teams', 'box_organization_teams_name_index'));
                } finally {
                    unlink($file);

                    Schema::dropIfExists('box_organization_teams');
                    Schema::dropIfExists('box_org_teams');
                }

                $this->assertContains('stored in rows: record type box-org-team is now box-organization-team, and rows keep the old one', $tool->left);
            }

            public function test_a_name_of_one_word_that_would_need_two_writings_is_refused(): void
            {
                $this->expectException(ExtensionRenameRefused::class);

                ExtensionNameForms::between(
                    ExtensionName::of('acme/boxes')->getOrThrow(new RuntimeException()),
                    ExtensionName::of('acme/box-labels')->getOrThrow(new RuntimeException()),
                );

            }

            public function test_a_new_root_of_another_name_is_refused(): void
            {
                $this->expectException(ExtensionRenameRefused::class);

                RenameExtension::fromArguments(['Library', 'Acme\\Archive']);
            }

            public function test_the_editor_folder_is_not_part_of_the_extension_tree(): void
            {
                $folder = base_path('tests/Fixtures/RefactorTools/RenameExtension/before');

                $this->assertFileExists($folder.'/.idea/box-org.iml');
                $this->assertNotContains($folder.'/.idea/box-org.iml', DomainFileReader::extensionFiles($folder));
            }
        };
    }
}
