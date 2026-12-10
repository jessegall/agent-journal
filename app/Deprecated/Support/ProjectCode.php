<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Skills\Navigation\Exceptions\FileOutsideRootFolder;
use App\Deprecated\Support\Bootstrap\Psr4ClassNameReader;
use App\Deprecated\Support\Exceptions\CodeReadOutsideProject;
use App\Deprecated\Support\Files\ClosedFolderList;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Dtos\FolderEntryList;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use App\Deprecated\Support\Files\FolderWalker;
use App\Deprecated\Support\Files\PathConfinement;
use App\Deprecated\Support\Files\RootFolderPathReader;
use App\Deprecated\Support\Files\RootFolderSettingReader;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use Composer\InstalledVersions;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use PhpOption\Option;

/**
 * The project's code as the application read it first. Its folder listings, source and class declarations are shared
 * for the life of the instance.
 *
 * @deprecated
 */
final class ProjectCode
{
    /**
     * @var array<string, list<class-string>>
     */
    private array $classes = [];

    /**
     * The folder listings read, by pattern.
     *
     * @var array<string, FolderEntryList>
     */
    private array $folders = [];

    /**
     * The class files read, by relative path.
     *
     * @var array<string, string>
     */
    private array $files = [];

    /**
     * How often each pattern or file was read from the disk.
     *
     * @var array<string, int>
     */
    private array $reads = [];

    private function __construct(
        private readonly string $projectRoot,
        private readonly PathConfinement $confinement,
        private readonly FolderWalker $walker,
        private readonly Psr4ClassNameReader $names,
        private readonly ReflectorFactory $reflectors,
    ) {}

    /**
     * Every class of the type declared directly in one of the folders, a folder pattern such as domain/*\/src/Commands
     * included, by class name. The folders are absolute, as a class names them from __DIR__.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return list<class-string<T>>
     */
    public static function in(string $folders, string $type): array
    {
        return self::current()->classesIn($folders, $type);
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return list<class-string<T>>
     */
    public function classesIn(string $folders, string $type): array
    {
        $found = $this->classes["{$folders}|{$type}"] ??= $this->read($folders, $type);

        $matching = array_filter($found, fn (string $class) => $this->reflectors->is($class, $type));

        return array_values($matching);
    }

    /**
     * The folder of the Artisan commands under a source root, such as app or a domain's src.
     */
    public static function consoleCommandFolder(string $sourceRoot): string
    {
        return $sourceRoot.'/Console/Commands';
    }

    /**
     * The Artisan commands declared directly in the console command folder of the source root whose service
     * providers live in this folder.
     *
     * @return list<class-string<Command>>
     */
    public static function consoleCommandsBeside(string $providerFolder): array
    {
        $sourceRoot = dirname($providerFolder);

        return self::in(self::consoleCommandFolder($sourceRoot), Command::class);
    }

    /**
     * The classes of the type in this instance's listing of the folders.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return list<class-string<T>>
     */
    private function read(string $folders, string $type): array
    {
        $classes = [];

        foreach ($this->folder($this->projectPathOf("{$folders}/*.php")) as $entry) {
            $class = $this->names->classOf($entry->stat->realPath);

            if ($this->isInstantiableType($class, $type)) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * The active application's code, or a fresh reader for the Composer project when called outside the application.
     */
    public static function current(): self
    {
        $container = Container::getInstance();

        if ($container->bound(self::class)) {
            return $container->make(self::class);
        }

        $root = self::rootOf($container);

        return self::over($root);
    }

    private static function rootOf(Container $container): string
    {
        if (self::isApplication($container)) {
            return $container->basePath();
        }

        return self::composerRoot();
    }

    private static function composerRoot(): string
    {
        return (string) realpath(InstalledVersions::getRootPackage()['install_path']);
    }

    /**
     * Code reads over a project root of their own, kept by the object alone.
     */
    public static function over(
        string $root,
        Psr4ClassNameReader|null $names = null,
        ReflectorFactory $reflectors = new CachedReflectorFactory(),
    ): self {
        $config = new Repository(['journal' => ['files' => ['root_folders' => ['project' => $root]]]]);
        $roots = new RootFolderPathReader(new RootFolderSettingReader($config));
        $closed = new ClosedFolderList($roots);
        $confinement = new PathConfinement($roots, $closed);

        $projectRoot = rtrim($root, '/');
        $walker = new FolderWalker($roots, $closed, $confinement);
        $classNames = $names ?? Psr4ClassNameReader::fromComposer();

        return new self($projectRoot, $confinement, $walker, $classNames, $reflectors);
    }

    /**
     * The project file path of an absolute path in this project's code, such as a folder a class names with __DIR__;
     * FileOutsideRootFolder when it lies outside the project.
     */
    public function projectPathOf(string $absolutePath): FilePath
    {
        if (! $this->isInsideProject($absolutePath)) {
            throw FileOutsideRootFolder::given();
        }

        return FilePath::in(RootFolder::Project, substr($absolutePath, strlen($this->projectRoot) + 1));
    }

    /**
     * The entries a pattern names, one level per '*', listed once by this reader.
     */
    public function folder(FilePath $pattern): FolderEntryList
    {
        $this->assertProject($pattern);

        return $this->folders[$pattern->relative] ??= $this->counted(
            $pattern,
            fn () => $this->walker->expand($pattern),
        );
    }

    /**
     * A file of the project's code, read once by this reader.
     */
    public function file(FilePath $file): string
    {
        $this->assertProject($file);

        return $this->files[$file->relative] ??= $this->counted($file, fn (): mixed => $this->readCounted($file));
    }

    /**
     * The real path of a file or folder of the project's code, refused as the funnel refuses any path: a climb, a
     * closed folder or a link out of the project.
     */
    public function realPathOf(FilePath $path): string
    {
        $this->assertProject($path);

        return $this->confinement->resolved($path);
    }

    /**
     * How often this reader read the pattern or file from the disk.
     */
    public function readCount(FilePath $path): int
    {
        return Option::fromArraysValue($this->reads, $path->relative)->getOrElse(0);
    }

    private function assertProject(FilePath $path): void
    {
        if ($path->rootFolder !== RootFolder::Project) {
            throw CodeReadOutsideProject::for($path->rootFolder);
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    private function counted(FilePath $path, Closure $read): mixed
    {
        try {
            return $read();
        } finally {
            $this->reads[$path->relative] = $this->readCount($path) + 1;
        }
    }

    private function readCounted(FilePath $file): mixed
    {
        $bytes = @file_get_contents($this->confinement->resolved($file));

        if ($bytes === false) {
            throw FileUnreadable::at($file->label());
        }

        return $bytes;
    }

    /** @phpstan-assert-if-true Application $container */
    private static function isApplication(Container $container): bool
    {
        return $container instanceof Application;
    }

    private function isInsideProject(string $absolutePath): bool
    {
        return str_starts_with($absolutePath, "{$this->projectRoot}/");
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $type
     *
     * @phpstan-assert-if-true =class-string<T> $class
     */
    private function isInstantiableType(string $class, string $type): bool
    {
        return $this->reflectors->is($class, $type) && $this->reflectors->make($class)->isInstantiable();
    }
}
