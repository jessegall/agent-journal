<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionGuide;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\Support\EngineTestCase;

/**
 * The classes the guide may name: those of the journal and of its example packages by their short name, and those the
 * guide makes up itself.
 */
final class GuideNames
{
    /**
     * The folders that hold the classes, from the root of the journal.
     */
    private const array FOLDERS = ['app', 'domain', 'tests/Support', 'tests/Fixtures/Packages'];

    /**
     * A line that declares a class, an interface, a trait or an enum.
     */
    private const string DECLARATION = '/^(?:final |abstract |readonly )*(?:class|interface|trait|enum) (\w+)/m';

    /**
     * An exported name of a TypeScript file.
     */
    private const string EXPORT = '/^export (?:async )?(?:function|const|type|interface) (\w+)/m';

    /**
     * @var array<string, list<string>> the full names by their short name
     */
    private array $classes = [];

    /**
     * @var array<string, list<string>> the full names the journal imports, by their short name
     */
    private array $imports = [];

    /**
     * @var array<string, true> the names of enum cases and of the folders of the example packages
     */
    private array $words = [];

    /**
     * @var array<string, true> the methods the journal declares
     */
    private array $methods = [];

    /**
     * @var array<string, true> those the helpers of its tests declare
     */
    private array $testMethods = [];

    /**
     * @var array<string, true> the short names the guide makes up
     */
    private array $madeUp = [];

    /**
     * @var list<string> the namespaces of the package the reader makes
     */
    private array $madeUpRoots = [];

    public function __construct(private readonly string $root, Filesystem $files)
    {
        foreach (self::FOLDERS as $folder) {
            foreach (Finder::create()->files()->in("{$this->root}/{$folder}")->name('*.php') as $file) {
                $code = $files->get($file->getPathname());

                if (preg_match('/^namespace ([^;]+);/m', $code, $namespace) === 1
                    && preg_match(self::DECLARATION, $code, $name) === 1) {
                    $this->classes[$name[1]][] = "{$namespace[1]}\\{$name[1]}";
                }

                preg_match_all('/^use ([\w\\\\]+)(?: as \w+)?;/m', $code, $uses);

                foreach ($uses[1] as $used) {
                    $this->imports[substr((string) strrchr("\\{$used}", '\\'), 1)][] = $used;
                }

                preg_match_all('/^    case (\w+)\b/m', $code, $cases);

                $this->words += array_fill_keys($cases[1], true);

                preg_match_all('/function (\w+)\(/', $code, $declared);

                $this->methods += array_fill_keys($declared[1], true);

                if (str_starts_with($file->getFilename(), 'Seeds')) {
                    $this->testMethods += array_fill_keys($declared[1], true);
                }
            }
        }

        $screens = Finder::create()->files()->in(["{$this->root}/resources/js", "{$this->root}/domain/*/resources/js"])
            ->name(['*.vue', '*.ts']);

        foreach ($screens as $file) {
            $this->words[$file->getFilenameWithoutExtension()] = true;

            preg_match_all(self::EXPORT, $files->get($file->getPathname()), $exports);

            $this->words += array_fill_keys($exports[1], true);
            $this->methods += array_fill_keys($exports[1], true);
        }

        foreach (Finder::create()->directories()->in("{$this->root}/tests/Fixtures/Packages") as $folder) {
            $this->words[$folder->getFilename()] = true;
        }
    }

    /**
     * Takes what the pages declare as made up, and every class they take from a namespace of those.
     *
     * @param  list<GuidePage>  $pages
     */
    public function learn(array $pages): void
    {
        $code = implode("\n", array_map(static fn (GuidePage $page): string => $page->text, $pages));

        preg_match_all('/^\s*namespace ([\w\\\\]+);/m', $code, $namespaces);
        preg_match_all('/\bacme\/([a-z][a-z0-9-]*)/', $code, $packages);

        foreach ($namespaces[1] as $namespace) {
            $segments = explode('\\', $namespace);

            if (! is_dir("{$this->root}/domain/".($segments[1] ?? ''))) {
                $this->madeUpRoots[] = implode('\\', array_slice($segments, 0, 2)).'\\';
            }
        }

        foreach (array_unique($packages[1]) as $package) {
            $name = Str::studly($package);

            if (! is_dir("{$this->root}/domain/{$name}")) {
                array_push($this->madeUpRoots, "Domain\\{$name}\\", "{$name}\\");
            }
        }

        preg_match_all('/(?:class|interface|trait|enum) ([A-Z]\w+)/', $code, $declared);
        preg_match_all('/^\s*use ([\w\\\\]+)(?: as (\w+))?;/m', $code, $uses, PREG_SET_ORDER);

        foreach ($declared[1] as $name) {
            $this->madeUp[$name] = true;
        }

        // What a file of the reader's package names without a use statement stands in its own namespace.
        foreach ($pages as $page) {
            foreach ($page->blocks as $block) {
                if (preg_match('/^namespace ([\w\\\\]+);/m', $block->code, $namespace) === 1
                    && $this->isMadeUp($namespace[1])) {
                    preg_match_all('/(?<![\w\\\\$>])([A-Z]\w+)(?=::)/', $block->code, $near);

                    foreach (array_diff($near[1], array_keys($this->classes)) as $name) {
                        $this->madeUp[$name] = true;
                    }
                }
            }
        }

        foreach ($uses as $use) {
            if ($this->isMadeUp($use[1])) {
                $this->madeUp[$use[2] ?? substr((string) strrchr($use[1], '\\'), 1)] = true;
            }
        }
    }

    /**
     * Whether the name is built around a class the guide makes up, such as the resource of its own record.
     */
    public function isBuiltOnMadeUp(string $name): bool
    {
        return array_any(
            array_keys($this->madeUp),
            static fn (string $made): bool => strlen($made) > 5 && $made !== $name && str_contains($name, $made),
        );
    }

    /**
     * Whether the method is one the journal writes for a record the guide makes up, such as createLine().
     */
    public function isMadeUpAccess(string $method): bool
    {
        if (preg_match('/^(?:get|all|count|create|set)([A-Z]\w*?)s?$/', $method, $found) !== 1) {
            return false;
        }

        return array_any(array_keys($this->madeUp), static fn (string $made): bool => str_ends_with($made, $found[1]));
    }

    /**
     * Whether the full name is of the package the reader makes.
     */
    public function isMadeUp(string $name): bool
    {
        return str_starts_with($name, 'Acme\\')
            || array_any($this->madeUpRoots, static fn (string $root): bool => str_starts_with("{$name}\\", $root));
    }

    /**
     * Whether a short name or a full one is a class, of the journal, of a library or made up.
     */
    public function knows(string $name): bool
    {
        $name = ltrim($name, '\\');

        if (str_contains($name, '\\')) {
            return $this->isMadeUp($name) || self::exists($name) || $this->isNamespace($name);
        }

        return isset($this->madeUp[$name]) || isset($this->classes[$name]) || isset($this->words[$name])
            || $this->isFacade($name) || self::exists($name) || $this->isBuiltOnMadeUp($name)
            || array_any($this->imports[$name] ?? [], static fn (string $full): bool => self::exists($full));
    }

    /**
     * Whether some class stands in the namespace.
     */
    private function isNamespace(string $name): bool
    {
        return array_any($this->classes, static fn (array $names): bool => array_any(
            $names,
            static fn (string $class): bool => str_starts_with($class, "{$name}\\"),
        ));
    }

    /**
     * Whether the class has the method, constant, property or case; true for a class whose members cannot be listed.
     */
    public function hasMember(string $class, string $member): bool
    {
        $class = ltrim($class, '\\');

        $names = str_contains($class, '\\')
            ? [$class]
            : [...($this->classes[$class] ?? []), ...($this->imports[$class] ?? [])];

        if (isset($this->madeUp[$class]) || $names === [] || $this->isFacade($class)) {
            return true;
        }

        foreach ($names as $name) {
            if (! self::exists($name)) {
                return true;
            }

            $reflection = new ReflectionClass($name);

            if ($reflection->isSubclassOf(Facade::class) || $reflection->hasMethod($member)
                || $reflection->hasConstant($member) || $reflection->hasProperty($member)
                || str_contains((string) $reflection->getDocComment(), "{$member}(")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the base test or a support class for tests has the method, for what a test calls on itself.
     */
    public function hasTestMethod(string $member): bool
    {
        return isset($this->testMethods[$member]) || new ReflectionClass(EngineTestCase::class)->hasMethod($member);
    }

    /**
     * Whether any class of the journal has the method, for a call the guide writes without its class.
     */
    public function hasMethodAnywhere(string $member): bool
    {
        return isset($this->methods[$member]) || function_exists($member);
    }

    /**
     * Whether a short name stands for a facade of Laravel.
     */
    private function isFacade(string $name): bool
    {
        return Facade::defaultAliases()->has($name);
    }

    /**
     * Whether the class, interface, trait or enum can be loaded.
     */
    private static function exists(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name) || enum_exists($name);
    }
}
