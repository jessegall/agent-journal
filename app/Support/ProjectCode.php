<?php

declare(strict_types=1);

namespace App\Support;

use App\Skills\Navigation\Exceptions\FileOutsidePlaces;
use App\Support\Bootstrap\CachedCodebase;
use App\Support\Bootstrap\Psr4ClassNames;
use App\Support\Exceptions\CodeReadOutsideProject;
use App\Support\Files\ClosedFolders;
use App\Support\Files\Data\FilePath;
use App\Support\Files\Data\FolderEntries;
use App\Support\Files\Enums\Place;
use App\Support\Files\Exceptions\FileUnreadable;
use App\Support\Files\FolderWalker;
use App\Support\Files\PathConfinement;
use App\Support\Files\PlaceRoots;
use App\Support\Files\PlaceRootSettings;
use Closure;
use Composer\InstalledVersions;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use App\Support\Reflection\Reflector;

/**
 * The project's own code as this process read it first: each folder listing and class file is read once and kept,
 * with no stat afterwards, because code cannot change while a process runs (Octane's watch restarts its workers).
 * It lives for the process, apart from any one application, so every boot in it takes the same answers.
 */
final class ProjectCode
{
    private static self|null $process = null;

    /**
     * The folder listings read, by pattern.
     *
     * @var array<string, FolderEntries>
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
        $found = CachedCodebase::in($folders, $type, fn () => self::read($folders, $type));

        return array_values(array_filter(
            $found,
            fn (string $class) => Reflector::factory()->is($class, $type),
        ));
    }

    /**
     * The folder of the Artisan commands under a source root, such as app or a domain's src.
     */
    public static function consoleCommandFolder(string $sourceRoot): string
    {
        return $sourceRoot.'/Console/Commands';
    }

    /**
     * The Artisan commands declared directly in the console command folder of a source root.
     *
     * @return list<class-string<Command>>
     */
    public static function consoleCommandsIn(string $sourceRoot): array
    {
        return self::in(self::consoleCommandFolder($sourceRoot), Command::class);
    }

    /**
     * The classes of the type in the process's one listing of the folders.
     *
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return list<class-string<T>>
     */
    private static function read(string $folders, string $type): array
    {
        $names = Psr4ClassNames::fromComposer();
        $code = self::ofProcess();
        $classes = [];

        foreach ($code->folder($code->projectPathOf("{$folders}/*.php")) as $entry) {
            $class = $names->classOf($entry->stat->realPath);

            if (Reflector::factory()->is($class, $type) && Reflector::of($class)->isInstantiable()) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * The code reads of this process, over the base path bootstrap/app.php gave the application, or before the
     * application exists, the root package Composer installed; never derived from where this class sits.
     */
    public static function ofProcess(): self
    {
        return self::$process ??= self::over(self::applicationRoot());
    }

    private static function applicationRoot(): string
    {
        $container = Container::getInstance();

        if ($container instanceof Application) {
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
    public static function over(string $root): self
    {
        $config = new Repository(['journal' => ['files' => ['places' => ['project' => $root]]]]);
        $roots = new PlaceRoots(new PlaceRootSettings($config));
        $closed = new ClosedFolders($roots);
        $confinement = new PathConfinement($roots, $closed);

        return new self(rtrim($root, '/'), $confinement, new FolderWalker($roots, $closed, $confinement));
    }

    /**
     * The project file path of an absolute path in this project's code, such as a folder a class names with __DIR__;
     * FileOutsidePlaces when it lies outside the project.
     */
    public function projectPathOf(string $absolutePath): FilePath
    {
        if (! str_starts_with($absolutePath, "{$this->projectRoot}/")) {
            throw FileOutsidePlaces::given();
        }

        return FilePath::in(Place::Project, substr($absolutePath, strlen($this->projectRoot) + 1));
    }

    /**
     * The entries a pattern names, one level per '*', listed from the disk once per process.
     */
    public function folder(FilePath $pattern): FolderEntries
    {
        $this->assertProject($pattern);

        return $this->folders[$pattern->relative] ??= $this->counted(
            $pattern,
            fn () => $this->walker->expand($pattern),
        );
    }

    /**
     * A file of the project's code, read from the disk once per process.
     */
    public function file(FilePath $file): string
    {
        $this->assertProject($file);

        return $this->files[$file->relative] ??= $this->counted($file, function () use ($file) {
            $bytes = @file_get_contents($this->confinement->resolved($file));

            if ($bytes === false) {
                throw FileUnreadable::at($file->label());
            }

            return $bytes;
        });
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
     * How often this process read the pattern or file from the disk: once, however often it was asked.
     */
    public function readCount(FilePath $path): int
    {
        return $this->reads[$path->relative] ?? 0;
    }

    private function assertProject(FilePath $path): void
    {
        if ($path->place !== Place::Project) {
            throw CodeReadOutsideProject::for($path->place);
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
}
