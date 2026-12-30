<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Composer\Autoload\ClassLoader;
use Generator;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Support\ScanCache\DeprecatedFile;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;
use Tests\Support\ScanCache\ScanCache;
use WeakReference;

/**
 * Every PHP file of the codebase as one tree the refactor tools change, step after step. Each file is parsed once,
 * through the cache the architecture tests share, and never again. A file's tree is read when a step asks for it and
 * kept only once a step changed it, so the whole codebase never sits in memory at once.
 */
final class CodebaseTree
{
    /**
     * The folders of the project that hold its PHP code.
     */
    public const array CODE_FOLDERS = [
        'app',
        'domain',
        'tests',
        'database',
        'routes',
        'config',
        'bootstrap',
        'lang',
        'tools',
        'packages',
    ];

    /**
     * The folders of the project that hold frontend files.
     */
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    /**
     * The folders of fixtures, which keep the faults their tests prove a rule finds: a tool never changes them, unless
     * a run names them itself.
     */
    private const string FIXTURES = '/tests/Fixtures/';

    /**
     * The memory from which the tree lets go of files it read, far enough under the limit of a run to go on.
     */
    private const int FULL_BYTES = 2 * 1024 ** 3;

    /**
     * The fewest files worth letting go at once.
     */
    private const int FILES_PER_RELEASE = 250;

    /**
     * The files a step changed or added, kept for the steps after it, by the path they were read from.
     *
     * @var array<string, TreeFile>
     */
    private array $touched = [];

    /**
     * The files a step looked a class up in, kept so a lookup reads each file once and a later step changes the same
     * tree, by path.
     *
     * @var array<string, TreeFile>
     */
    private array $lookedUp = [];

    /**
     * The files the tree let go, by path: a step that still holds one gets the same copy again.
     *
     * @var array<string, WeakReference<TreeFile>>
     */
    private array $released = [];

    private readonly NodeFinder $finder;

    /**
     * @param  list<string>  $paths  every PHP file of the codebase
     * @param  string|null  $root  the folder the codebase lives in, the folder every path shares when none is given
     * @param  list<string>  $generatedPaths  the files of folders that hold generated code, which no step walks
     * @param  bool  $limitsWritesToRoot
     */
    public function __construct(
        private readonly array $paths,
        private readonly string|null $root = null,
        private readonly array $generatedPaths = [],
        private readonly bool $limitsWritesToRoot = false,
    ) {
        $this->finder = new NodeFinder();
    }

    /**
     * The folder this tree's codebase lives in.
     */
    public function root(): string
    {
        return $this->root ?? self::folderSharedBy($this->paths);
    }

    /**
     * Whether the target can be written by a tool operating on this tree.
     */
    public function permitsWrite(string $path): bool
    {
        if (! $this->limitsWritesToRoot) {
            return true;
        }

        $root = $this->root();

        if (! str_starts_with($path, $root.'/') || in_array('..', explode('/', $path), true)) {
            return false;
        }

        $existing = $path;

        while (! file_exists($existing) && ! is_link($existing)) {
            $existing = dirname($existing);
        }

        $resolved = realpath($existing);

        return is_string($resolved) && ($resolved === $root || str_starts_with($resolved, $root.'/'));
    }

    /**
     * @param  list<string>  $paths
     * @return string
     */
    private static function folderSharedBy(array $paths): string
    {
        $shared = $paths === [] ? [] : explode('/', dirname($paths[0]));

        foreach ($paths as $path) {
            $segments = explode('/', dirname($path));
            $same = 0;

            while (isset($shared[$same], $segments[$same]) && $shared[$same] === $segments[$same]) {
                $same++;
            }

            $shared = array_slice($shared, 0, $same);
        }

        return implode('/', $shared);
    }

    /**
     * The files of an extension that is not the project: nothing is written outside its folder, and its classes are
     * found by its own composer.json.
     *
     * @param  string  $root  the folder of the extension
     * @param  list<string>  $only  folders and files relative to that folder
     * @return self
     */
    public static function ofPackage(string $root, array $only = []): self
    {
        $paths = DomainFileReader::extensionFiles($root);

        if ($only !== []) {
            $paths = array_values(array_filter($paths, static fn (string $path): bool => self::isWithin($path, $root, $only)));
        }

        $php = array_values(array_filter($paths, static fn (string $path): bool => str_ends_with($path, '.php')));
        $written = array_values(array_filter($php, DomainFileReader::isHandWrittenPhp(...)));
        $generated = array_values(array_diff($php, $written));
        $vue = array_values(array_filter($paths, static fn (string $path): bool => str_ends_with($path, '.vue')));

        return new self([...$written, ...$vue], $root, $generated, limitsWritesToRoot: true);
    }

    /**
     * Whether the tree holds an extension in its own folder rather than the project.
     */
    public function isPackage(): bool
    {
        return $this->limitsWritesToRoot;
    }

    /**
     * Every file of the extension as text, PHP left out, the deleted ones too.
     *
     * @param  list<string>  $patterns  base names such as *.md or *.vue
     * @return list<TreeFile>
     */
    public function packageTextFiles(array $patterns = ['*.md', '*.json', '*.ts', '*.js', '*.vue', '*.css', '*.yml', '*.yaml', '*.sh', '*.txt', '*.html']): array
    {
        $paths = DomainFileReader::namedLikeAny(DomainFileReader::extensionFiles($this->root()), $patterns);

        return array_map($this->textFile(...), $paths);
    }

    /**
     * The Vue and TypeScript files: the project's two folders of them, or all of an extension.
     *
     * @return list<TreeFile>
     */
    public function frontendFiles(): array
    {
        if ($this->isPackage()) {
            return $this->packageTextFiles(['*.vue', '*.ts']);
        }

        $files = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            array_push($files, ...$this->textFilesUnder($this->root().'/'.$folder, ['*.vue', '*.ts']));
        }

        return $files;
    }

    /**
     * Whether a file is within any of the folders and files named from the root.
     *
     * @param  string  $file
     * @param  string  $root
     * @param  list<string>  $only
     * @return bool
     */
    private static function isWithin(string $file, string $root, array $only): bool
    {
        $relative = substr($file, strlen($root) + 1);

        return array_any($only, static fn (string $path): bool => $relative === $path || str_starts_with($relative, rtrim($path, '/').'/'));
    }

    /**
     * The tree of the project's PHP code under its root, or of the given folders and files of it only; the fixtures are
     * in it only when a given path names them.
     *
     * @param  string  $root
     * @param  list<string>  $only  folders and files relative to the root
     * @return self
     */
    public static function ofProject(string $root, array $only = []): self
    {
        $chosen = $only === [] ? self::CODE_FOLDERS : $only;
        $paths = array_map(static fn (string $path) => "{$root}/{$path}", $chosen);
        $folders = array_values(array_filter($paths, is_dir(...)));
        $namedFiles = array_values(array_filter($paths, is_file(...)));

        $files = [...DomainFileReader::in($folders), ...$namedFiles];

        $current = array_filter($files, self::isCurrentCode(...));
        $namesFixtures = array_filter($chosen, static fn (string $path): bool => str_contains("/{$path}/", self::FIXTURES)) !== [];
        $kept = $namesFixtures ? $current : array_filter($current, self::isNoFixture(...));

        return new self(array_values($kept), $root, DomainFileReader::generatedIn($folders));
    }

    /**
     * Every file of the codebase, the changed ones as they now are. With words given, only the files whose code holds one
     * of them are read, so a step that looks for some names skips the rest without reading their trees.
     *
     * A test of the file's cached tree, before it is cloned, skips a file the step has nothing to do in. A file is cloned
     * once per run: a later pass gets the same copy.
     *
     * @param  string|list<string>|null  $mentioning
     * @param  (callable(list<Node>): bool)|null  $holds  a test of the file's tree as parsed: no names resolved, no parents
     * @param  (callable(string): bool)|null  $within  which paths to read
     * @return Generator<int, TreeFile>
     */
    public function files(
        string|array|null $mentioning = null,
        callable|null $holds = null,
        callable|null $within = null,
    ): Generator {
        foreach ($this->touched as $file) {
            if ($within === null || $within($file->path)) {
                yield $file;
            }
        }

        foreach ($this->paths as $path) {
            if (isset($this->touched[$path]) || ($within !== null && ! $within($path))) {
                continue;
            }

            $known = $this->readFileAt($path);

            $code = $known === null
                ? ScanCache::cachedCode($path)->getOrCall(static fn (): string => ParsedFile::fromPath($path)->code)
                : $known->code;

            if (! self::mentions($code, $mentioning)) {
                continue;
            }

            $original = $known === null ? ParsedTreeCache::raw($path, $code) : [];

            if ($known === null && $holds !== null && ! $holds($original)) {
                continue;
            }

            $file = $known ?? $this->keep(self::fromOriginal($path, $code, $original));

            // A step that stops early still keeps the file it changed last.
            try {
                yield $file;
            } finally {
                $this->keepWhenTouched($file);
            }
        }
    }

    /**
     * The files of folders that hold generated code, which files() leaves out, so a generator finds what it wrote before.
     *
     * @return list<TreeFile>
     */
    public function generatedFiles(): array
    {
        $files = [];

        foreach ($this->generatedPaths as $path) {
            $files[] = $this->fileOf($path);
        }

        return $files;
    }

    /**
     * Every node of the class in the codebase, with the file it is in.
     *
     * @template T of Node
     *
     * @param  class-string<T>  $class
     * @param  string|list<string>|null  $mentioning
     * @param  (callable(T): bool)|null  $where  a test of the node itself; it also picks the files to clone, run on their
     *                                           cached trees, so it reads no resolved name and no parent
     * @param  (callable(string): bool)|null  $within  which paths to read
     * @return Generator<int, array{TreeFile, T}>
     */
    public function nodesOf(
        string $class,
        string|array|null $mentioning = null,
        callable|null $where = null,
        callable|null $within = null,
    ): Generator {
        $isWanted = static fn (Node $node): bool => $node instanceof $class && ($where === null || $where($node));
        $holds = fn (array $statements): bool => $this->finder->findFirst($statements, $isWanted) !== null;

        foreach ($this->files($mentioning, $holds, $within) as $file) {
            foreach ($this->finder->findInstanceOf($file->statements, $class) as $node) {
                if ($where === null || $where($node)) {
                    yield [$file, $node];
                }
            }
        }
    }

    /**
     * The declaration of a class of the project, generated code included, as the tree now holds it; none for a class
     * outside the codebase.
     */
    public function classDeclaration(string $class): ClassLike|null
    {
        $path = $this->pathOfClass($class);

        if (! $this->holds($path)) {
            return null;
        }

        $file = $this->declaringFileOf($class);

        /**
         * @var ClassLike|null $declaration
         */
        $declaration = $this->finder->findFirst(
            $file->statements,
            static fn (Node $node): bool => $node instanceof ClassLike && $node->namespacedName?->toString() === $class,
        );

        return $declaration;
    }

    /**
     * The file that declares a class of the project, generated code included, as the tree now holds it.
     */
    public function declaringFileOf(string $class): TreeFile|null
    {
        $path = $this->pathOfClass($class);

        if (! $this->holds($path)) {
            return null;
        }

        return $this->fileOf($path);
    }

    /**
     * The file of the codebase whose path ends in the given one, such as app/Shelf.php; none when no file does, or
     * more than one.
     *
     * @param  string  $path
     * @return Option<TreeFile>
     */
    public function fileAt(string $path): Option
    {
        $found = array_values(array_filter($this->paths, static fn (string $known): bool => str_ends_with($known, "/{$path}")));

        if (count($found) !== 1) {
            return new None();
        }

        [$known] = $found;

        return new Some($this->fileOf($known));
    }

    /**
     * Whether the path is a file of the codebase the tree holds, walked or generated.
     */
    private function holds(string|null $path = null): bool
    {
        return $path !== null && (in_array($path, $this->paths, true) || in_array($path, $this->generatedPaths, true));
    }

    /**
     * The method a class declares, takes from a trait it uses or inherits from a parent class of the project, as the
     * tree now holds it.
     */
    public function methodOf(string $class, string $method): ClassMethod|null
    {
        $declaration = $this->classDeclaration($class);

        if ($declaration === null) {
            return null;
        }

        $found = $declaration->getMethod($method);

        foreach ($found === null ? $declaration->getTraitUses() : [] as $use) {
            foreach ($use->traits as $trait) {
                $found ??= $this->methodOf(self::resolvedNameOf($trait), $method);
            }
        }

        if ($found !== null || ! $declaration instanceof Class_ || $declaration->extends === null) {
            return $found;
        }

        return $this->methodOf(self::resolvedNameOf($declaration->extends), $method);
    }

    /**
     * The full name a name in the tree stands for, as the name resolver noted it beside the name as written.
     */
    public static function resolvedNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * Adds a new file a step wrote, such as a command; the next commit prints it.
     *
     * @param  string  $path
     * @param  list<Stmt>  $statements
     * @return TreeFile
     */
    public function addFile(string $path, array $statements): TreeFile
    {
        $file = new TreeFile($path, [], $statements);

        $file->markChanged();

        $this->touched[$path] = $file;

        return $file;
    }

    /**
     * A file that is not PHP, such as a guideline, a list or a frontend file, as text: a step reads its code and
     * changes it with rewriteText(), or deletes it. A file that does not exist yet has no code until a step writes it.
     */
    public function textFile(string $path): TreeFile
    {
        $known = $this->touched[$path] ?? $this->readFileAt($path);

        if ($known !== null) {
            return $known;
        }

        $readCode = Option::when(is_file($path), static fn () => ParsedFile::fromPath($path)->code);

        return $this->keep(new TreeFile($path, [], [], $readCode));
    }

    /**
     * The migrations of the codebase that were shipped; none when it has no list of them.
     */
    public function shippedMigrations(): ShippedMigrationList
    {
        $list = $this->textFile($this->root().'/'.ShippedMigrationList::PATH);

        return $list->codeAsRead()->map(ShippedMigrationList::fromText(...))->getOrCall(ShippedMigrationList::empty(...));
    }

    /**
     * A file's code as the steps left it: its committed code when a step changed it, else as it was read; none for a
     * file a step deleted.
     *
     * @param  string  $path
     * @return Option<string>
     */
    public function codeOf(string $path): Option
    {
        $this->keepChangedResolvers();

        $file = $this->touched[$path] ?? null;

        if ($file === null) {
            $code = ParsedFile::fromPath($path)->code;

            return new Some($code);
        }

        if ($file->isDeleted()) {
            return new None();
        }

        return $file->writtenCode();
    }

    /**
     * The text files under a folder whose base names match one of the patterns, such as *.md or *.vue.
     *
     * @param  string  $folder
     * @param  non-empty-list<string>  $patterns
     * @return list<TreeFile>
     */
    public function textFilesUnder(string $folder, array $patterns): array
    {
        $paths = is_dir($folder) ? DomainFileReader::matching([$folder], $patterns) : [];

        return array_map($this->textFile(...), $paths);
    }

    /**
     * The files a step changed or added since the last commit.
     *
     * @return list<TreeFile>
     */
    public function changedFiles(): array
    {
        $this->keepChangedResolvers();

        return array_values(array_filter($this->touched, static fn (TreeFile $file) => $file->isChanged()));
    }

    /**
     * Every file that waits to be written.
     *
     * @return list<TreeFile>
     */
    public function touchedFiles(): array
    {
        $this->keepChangedResolvers();

        return array_values($this->touched);
    }

    /**
     * The file the autoloader loads the class from, without loading it.
     */
    private function pathOfClass(string $class): string|null
    {
        if ($this->isPackage()) {
            return PackageManifest::of($this)->pathOf($class)
                ->map(fn (string $path): string => "{$this->root()}/{$path}")
                ->getOrElse(null);
        }

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            $path = $loader->findFile($class);

            if ($path !== false) {
                return (string) realpath($path);
            }
        }

        return null;
    }

    /**
     * Whether the file is code a tool changes: none marked `@deprecated`.
     */
    private static function isCurrentCode(string $path): bool
    {
        return ! DeprecatedFile::is($path);
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isNoFixture(string $path): bool
    {
        return ! str_contains($path, self::FIXTURES);
    }

    /**
     * @param  string  $code
     * @param  string|list<string>|null  $words
     * @return bool
     */
    private static function mentions(string $code, string|array|null $words = null): bool
    {
        if ($words === null) {
            return true;
        }

        foreach ((array) $words as $word) {
            if (str_contains($code, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The file at the path as the tree now holds it, read when it was not yet.
     */
    private function fileOf(string $path): TreeFile
    {
        return $this->touched[$path]
            ?? $this->readFileAt($path)
            ?? $this->keep(self::read($path, ParsedFile::fromPath($path)->code));
    }

    /**
     * The copy of a file that was read before and not changed, while the tree or a step still holds it.
     */
    private function readFileAt(string $path): TreeFile|null
    {
        return $this->lookedUp[$path] ?? ($this->released[$path] ?? null)?->get();
    }

    /**
     * Keeps a file that was just read, and lets go of the others once they fill the memory.
     */
    private function keep(TreeFile $file): TreeFile
    {
        if (count($this->lookedUp) >= self::FILES_PER_RELEASE && memory_get_usage() > self::FULL_BYTES) {
            $this->releaseUnchanged();
        }

        $file->whenTouched(fn () => $this->keepWhenTouched($file));

        return $this->lookedUp[$file->readPath] = $file;
    }

    /**
     * Lets go of every file no step changed: a later walk reads it again, unless a step still holds it.
     */
    private function releaseUnchanged(): void
    {
        $this->keepChangedResolvers();

        foreach ($this->lookedUp as $path => $file) {
            $this->released[$path] = WeakReference::create($file);
        }

        $this->lookedUp = [];

        // A tree's nodes name their parents, so only the collector frees them.
        gc_collect_cycles();
    }

    /**
     * Keeps every file a step changed through a lookup, such as a class it moved, with the changed files.
     */
    private function keepChangedResolvers(): void
    {
        foreach ($this->lookedUp as $file) {
            $this->keepWhenTouched($file);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function keepWhenTouched(TreeFile $file): void
    {
        if ($file->isTouched()) {
            $this->touched[$file->readPath] = $file;

            unset($this->lookedUp[$file->readPath], $this->released[$file->readPath]);
        }
    }

    /**
     * A file's tree from its one parse: the original, and a working clone with every name resolved
     * beside it as written and every node linked to its parent.
     */
    private static function read(string $path, string $code): TreeFile
    {
        return self::fromOriginal($path, $code, ParsedTreeCache::raw($path, $code));
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @param  list<Stmt>  $original
     * @return TreeFile
     */
    private static function fromOriginal(string $path, string $code, array $original): TreeFile
    {
        $resolver = new NameResolver(null, ['replaceNodes' => false]);
        $traverser = new NodeTraverser(new CloningVisitor(), $resolver, new ParentConnectingVisitor());

        /**
         * @var list<Stmt> $statements the visitors clone and annotate each node, so every statement stays one
         */
        $statements = array_values($traverser->traverse($original));

        return new TreeFile($path, $original, $statements, new Some($code));
    }
}
