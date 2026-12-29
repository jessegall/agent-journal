<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Container;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves Vue and TypeScript files, each with its test beside it, and rewrites every import that names them, in the
 * project's frontend: through an alias of vite.config.ts where the new folder has one, else as a relative path. Given
 * as `old/path.vue:new/path.vue` pairs from the project's root. An import of a domain's file that goes through the
 * shell or leaves its domain goes through the alias of what it names, also when nothing moves. In an extension the
 * paths are from its folder, and only its relative imports change, as its aliases name the journal's own files.
 */
final class MoveFrontend extends RefactorTool implements ArgumentReceiver
{
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    private const array PATTERNS = ['*.vue', '*.ts'];

    /**
     * The extension a TypeScript import leaves out, such as @/echo for resources/js/echo.ts.
     */
    private const string SCRIPT_EXTENSION = '.ts';

    /**
     * The alias of the shell, which holds every frontend file of core.
     */
    private const string SHELL = '@';

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $moves  old path to new path, from the project's root
     * @param  string  $root
     * @param  array<string, string>  $modules
     */
    public function __construct(
        private readonly array $moves,
        private readonly string $root,
        private readonly array $modules = [],
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $root = dirname(__DIR__, 5);
        $moves = [];

        foreach ($arguments as $argument) {
            $line = trim(explode('#', $argument, 2)[0]);

            if (str_starts_with($line, '--root=')) {
                $root = rtrim(substr($line, 7), '/');
            } elseif (Option::fromValue($line)->isDefined() && ! str_starts_with($line, '--')) {
                [$old, $new] = explode(':', $line, 2);

                $moves[$old] = $new;
            }
        }

        return new self($moves, $root);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->moveFiles(...)];
    }

    /**
     * Moves the files the tool was built with, and rewrites every import that names them.
     */
    public function moveFiles(CodebaseTree $tree): void
    {
        $root = $tree->isPackage() ? $tree->root() : $this->root;
        $files = $this->frontendFiles($tree, $root);
        $moves = $this->withTests($this->withFolders($files, $root), $root);
        $aliases = $tree->isPackage() ? [] : $this->aliasesOf($tree->textFile("{$root}/vite.config.ts")->writtenCode());

        foreach ($files as $file) {
            $path = substr($file->path, strlen($root) + 1);
            $destination = $moves[$path] ?? $path;
            $source = $file->committedCode();
            $rewritten = $this->rewrittenImports($source, $path, $destination, $moves, $aliases);

            if (isset($moves[$path])) {
                $tree->textFile("{$root}/{$destination}")->rewriteText($rewritten);

                $file->delete();
            } else {
                $file->rewriteText($rewritten);
            }
        }
    }

    /**
     * The moves with each folder replaced by the files in it.
     *
     * @param  list<TreeFile>  $files
     * @return array<string, string>
     */
    private function withFolders(array $files, string $root): array
    {
        $moves = [];

        foreach ($this->moves as $old => $new) {
            foreach ($files as $file) {
                $path = substr($file->path, strlen($root) + 1);

                if ($path === $old || str_starts_with($path, "{$old}/")) {
                    $moves[$path] = $new.substr($path, strlen($old));
                }
            }
        }

        return $moves;
    }

    /**
     * Each file to move, its test beside it included when there is one.
     *
     * @param  array<string, string>  $moves
     * @return array<string, string>
     */
    private function withTests(array $moves, string $root): array
    {
        $all = $moves;

        foreach ($moves as $old => $new) {
            $oldTest = $this->testOf($old);

            if (is_file("{$root}/{$oldTest}")) {
                $all[$oldTest] = $this->testOf($new);
            }
        }

        return $all;
    }

    /**
     * @param  string  $path
     * @return string
     */
    private function testOf(string $path): string
    {
        return (string) preg_replace('/\.(vue|ts)$/', '.test.ts', $path);
    }

    /**
     * The import aliases and the folders they name, longest first; the default alias alone without a config.
     *
     * @param  Option<string>  $config  the code of vite.config.ts; none when it is not there
     * @return array<string, string>
     */
    private function aliasesOf(Option $config = new None()): array
    {
        $aliases = ['@' => 'resources/js'];

        foreach ($config as $source) {
            preg_match_all("/'(@[\\w\\/-]*)':\\s*(?:fileURLToPath\\(new URL\\()?'([^']+)'/", $source, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $aliases[$match[1]] = rtrim($match[2], '/');
            }
        }

        uksort($aliases, fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        return $aliases;
    }

    /**
     * @param  CodebaseTree  $tree
     * @return list<TreeFile>
     */
    private function frontendFiles(CodebaseTree $tree, string $root): array
    {
        if ($tree->isPackage()) {
            return $tree->packageTextFiles(['*.vue', '*.ts']);
        }

        $files = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            $textFilesUnder = $tree->textFilesUnder("{$root}/{$folder}", self::PATTERNS);

            array_push($files, ...$textFilesUnder);
        }

        return array_values(array_filter($files, fn (TreeFile $file) => ! str_contains($file->path, 'node_modules/')));
    }

    /**
     * @param  string  $source
     * @param  string  $file
     * @param  string  $destination
     * @param  array<string, string>  $moves
     * @param  array<string, string>  $aliases
     * @return string
     */
    private function rewrittenImports(string $source, string $file, string $destination, array $moves, array $aliases): string
    {
        return (string) preg_replace_callback(
            '/(from\s+|import\s*\(\s*|import\s+|vi\.mock\(\s*)(["\'])([^"\']+)\2/',
            fn (array $match): string => $match[1].$match[2]
                .$this->specifierAfter($match[3], $file, $destination, $moves, $aliases).$match[2],
            $source,
        );
    }

    /**
     * The specifier an import needs once the moves are made: unchanged unless it names a moved file, or is relative
     * from a file that moves.
     *
     * @param  string  $specifier
     * @param  string  $file
     * @param  string  $destination
     * @param  array<string, string>  $moves
     * @param  array<string, string>  $aliases
     * @return string
     */
    private function specifierAfter(string $specifier, string $file, string $destination, array $moves, array $aliases): string
    {
        if (isset($this->modules[$specifier])) {
            return $this->modules[$specifier];
        }

        $named = $this->targetOf($specifier, $file, $aliases);

        if ($named === null) {
            return $specifier;
        }

        $isWithoutExtension = ! isset($moves[$named]) && isset($moves[$named.self::SCRIPT_EXTENSION]);
        $target = $isWithoutExtension ? $named.self::SCRIPT_EXTENSION : $named;
        $isMovedTarget = isset($moves[$target]);
        $isRelativeFromMovedFile = $destination !== $file && str_starts_with($specifier, '.');

        $isPastItsAlias = self::leavesItsDomain($specifier, $file, $named) && self::aliasOf($target, $aliases) !== self::SHELL;

        if (! $isMovedTarget && ! $isRelativeFromMovedFile && ! $isPastItsAlias) {
            return $specifier;
        }

        $rewritten = $this->specifierFor($moves[$target] ?? $target, $destination, $aliases);

        if ($isWithoutExtension) {
            return substr($rewritten, 0, -strlen(self::SCRIPT_EXTENSION));
        }

        return $rewritten;
    }

    /**
     * The project path an import names, or none for a package.
     *
     * @param  string  $specifier
     * @param  string  $file
     * @param  array<string, string>  $aliases
     * @return string|null
     */
    private function targetOf(string $specifier, string $file, array $aliases): string|null
    {
        if (str_starts_with($specifier, '.')) {
            return $this->normalised(dirname($file).'/'.$specifier);
        }

        foreach ($aliases as $alias => $folder) {
            if ($specifier === $alias || str_starts_with($specifier, $alias.'/')) {
                return $folder.substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * How a file at the destination imports the target: relatively when the target sits in its folder or below, else
     * through an alias that holds the target.
     *
     * @param  string  $target
     * @param  string  $destination
     * @param  array<string, string>  $aliases
     * @return string
     */
    private function specifierFor(string $target, string $destination, array $aliases): string
    {
        $relative = $this->relativePath(dirname($destination), $target);

        if (! str_starts_with($relative, '../')) {
            return $relative;
        }

        $alias = self::aliasOf($target, $aliases);

        if ($alias === null) {
            return $relative;
        }

        return $alias.substr($target, strlen($aliases[$alias]));
    }

    /**
     * The longest alias whose folder holds the target; none when no alias does.
     *
     * @param  string  $target
     * @param  array<string, string>  $aliases
     * @return string|null
     */
    private static function aliasOf(string $target, array $aliases): string|null
    {
        return array_find_key($aliases, static fn (string $folder): bool => str_starts_with($target, "{$folder}/"));
    }

    /**
     * Whether a domain's file names the target through the shell, or by a relative path out of its own domain.
     */
    private static function leavesItsDomain(string $specifier, string $file, string $target): bool
    {
        $domain = strstr($file, '/resources/js/', true);

        if ($domain === false || ! str_starts_with($file, 'domain/')) {
            return false;
        }

        return str_starts_with($specifier, self::SHELL.'/')
            || (str_starts_with($specifier, '.') && ! str_starts_with($target, "{$domain}/"));
    }

    /**
     * @param  string  $from
     * @param  string  $to
     * @return string
     */
    private function relativePath(string $from, string $to): string
    {
        $fromFolders = explode('/', $from);
        $toFolders = explode('/', $to);

        while ($fromFolders !== [] && $toFolders !== [] && $fromFolders[0] === $toFolders[0]) {
            array_shift($fromFolders);
            array_shift($toFolders);
        }

        $path = str_repeat('../', count($fromFolders)).implode('/', $toFolders);

        if (str_starts_with($path, '../')) {
            return $path;
        }

        return './'.$path;
    }

    /**
     * @param  string  $path
     * @return string
     */
    private function normalised(string $path): string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif (self::isNamedSegment($segment)) {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    /**
     * Whether the segment of a path names a folder or a file, rather than being empty or a dot on its own.
     */
    private static function isNamedSegment(string $segment): bool
    {
        return Option::fromValue($segment)->isDefined() && $segment !== '.';
    }

    // ----------[ Tests ]----------

    /**
     * The frontend file mover: a component moved with its test is imported by its new folder everywhere, relatively when
     * near and through an alias when far, and nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    ToolFixtureCase::onPackage(
                        'a folder of an extension moves with its test, and only its own relative imports follow',
                        MoveFrontend::fromArguments(['resources/js/components/books:resources/js/components/library']),
                        'tests/Fixtures/RefactorTools/PackageFrontend',
                    ),
                ];
            }

            private const string OLD = 'resources/js/components/form/Pair.vue';

            private const string NEW = 'resources/js/pages/account/partials/Pair.vue';

            private string $tree;

            /**
             * {@inheritDoc}
             */
            #[Override]
            protected function setUp(): void
            {
                $this->tree = sys_get_temp_dir().'/move-frontend-'.bin2hex(random_bytes(4));

                $this->write('vite.config.ts', "alias: {\n    '@components': fileURLToPath(new URL('resources/js/components', import.meta.url)),\n},\n");
                $this->write(self::OLD, "<script setup lang=\"ts\">\nimport Field from \"./Field.vue\";\n</script>\n");
                $this->write('resources/js/components/form/Pair.test.ts', "import Pair from \"@components/form/Pair.vue\";\n");
                $this->write('resources/js/components/form/Field.vue', "<template><input /></template>\n");
                $this->write('resources/js/pages/account/Name.vue', "<script setup lang=\"ts\">\nimport Pair from \"@components/form/Pair.vue\";\n</script>\n");
            }

            /**
             * {@inheritDoc}
             */
            #[Override]
            protected function tearDown(): void
            {
                exec('rm -rf '.escapeshellarg($this->tree));
            }

            public function test_a_moved_component_and_its_test_are_imported_from_their_new_folder(): void
            {
                $files = $this->move(self::OLD.':'.self::NEW);

                $this->assertTrue($files[$this->tree.'/'.self::OLD]->isDeleted());
                $this->assertStringContainsString('"./partials/Pair.vue"', $files[$this->tree.'/resources/js/pages/account/Name.vue']->committedCode());
                $this->assertStringContainsString('"./Pair.vue"', $files[$this->tree.'/resources/js/pages/account/partials/Pair.test.ts']->committedCode());
                $this->assertStringContainsString('"@components/form/Field.vue"', $files[$this->tree.'/'.self::NEW]->committedCode());
            }

            public function test_a_folder_moves_with_all_it_holds(): void
            {
                $files = $this->move('resources/js/components/form:resources/js/components/field');

                $this->assertTrue($files[$this->tree.'/'.self::OLD]->isDeleted());
                $this->assertStringContainsString('"@components/field/Pair.vue"', $files[$this->tree.'/resources/js/pages/account/Name.vue']->committedCode());
            }

            public function test_an_alias_import_and_a_mock_without_the_extension_follow_a_moved_module(): void
            {
                $this->write('resources/js/echo.ts', "export const echo = 1;\n");
                $this->write('resources/js/app.ts', "import { echo } from \"@/echo\";\nvi.mock(\"@/echo\", () => ({}));\n");

                $files = $this->move('resources/js/echo.ts:resources/js/shared/echo.ts');
                $app = $files[$this->tree.'/resources/js/app.ts']->committedCode();

                $this->assertStringContainsString('from "./shared/echo"', $app);
                $this->assertStringContainsString('vi.mock("./shared/echo"', $app);
            }

            public function test_a_file_of_a_domain_names_the_shell_and_another_domain_through_their_aliases(): void
            {
                $panel = 'domain/Shelves/resources/js/pages/Panel.vue';

                $this->write('vite.config.ts', "alias: {\n    '@shared': 'resources/js/shared',\n    '@domain/boxes': 'domain/Boxes/resources/js',\n},\n");
                $this->write('resources/js/echo.ts', "export const echo = 1;\n");
                $this->write('domain/Boxes/resources/js/exports/Box.vue', "<template><div /></template>\n");
                $this->write($panel, "import { echo } from \"@/shared/echo\";\nimport Box from \"../../../../Boxes/resources/js/exports/Box.vue\";\n");

                $code = $this->move(self::OLD.':'.self::NEW)["{$this->tree}/{$panel}"]->committedCode();

                $this->assertStringContainsString('"@shared/echo"', $code);
                $this->assertStringContainsString('"@domain/boxes/exports/Box.vue"', $code);
            }

            public function test_nothing_is_written(): void
            {
                $this->move(self::OLD.':'.self::NEW);

                $this->assertFileExists($this->tree.'/'.self::OLD);
                $this->assertFileDoesNotExist($this->tree.'/'.self::NEW);
            }

            /**
             * @param  string  $path
             * @param  string  $source
             * @return void
             */
            private function write(string $path, string $source): void
            {
                $file = $this->tree.'/'.$path;
                $folder = dirname($file);

                if (! is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }

                file_put_contents($file, $source);
            }

            /**
             * The files the run touched, by path.
             *
             * @param  string  $pair
             * @return array<string, TreeFile>
             */
            private function move(string $pair): array
            {
                $tree = new CodebaseTree([]);
                $tool = MoveFrontend::fromArguments([$pair, '--root='.$this->tree]);

                $tool->run($tree, new Committer(false), new Container());

                $files = [];

                foreach ($tree->touchedFiles() as $file) {
                    $files[$file->path] = $file;
                }

                return $files;
            }
        };
    }
}
