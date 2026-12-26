<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\DocblockScan;
use Tests\Architecture\Support\NameUse;
use Tests\Support\ScanCache\Exceptions\ParseFailed;

/**
 * One PHP file's code and its tree, with every name resolved and every node linked to its parent, as ParsedTreeCache made
 * it once; the tree is read only when a scan first asks for it.
 */
final class ParsedFile
{
    /**
     * The file's tree, every name resolved and every node linked to its parent.
     *
     * @var list<Node>
     */
    public array $statements {
        get => $this->tree ??= ParsedTreeCache::of($this->path, $this->code);
    }

    /**
     * @var list<Node>|null
     */
    private array|null $tree = null;

    /**
     * The file's tree with names kept as written and each full name noted beside them, for a rule that reads a file's
     * imports and the names it writes.
     *
     * @var list<Node>
     */
    public array $writtenStatements {
        get => $this->writtenTree ??= ParsedTreeCache::written($this->path, $this->code);
    }

    /**
     * @var list<Node>|null
     */
    private array|null $writtenTree = null;

    /**
     * @var list<NameUse>|null
     */
    private array|null $docblockNames = null;

    /**
     * The text of each other file a rule read, by its path.
     *
     * @var array<string, string>
     */
    private static array $texts = [];

    /**
     * The files of each pattern a rule listed.
     *
     * @var array<string, list<string>>
     */
    private static array $listings = [];

    private function __construct(
        public readonly string $path,
        public readonly string $code,
    ) {}

    /**
     * @param  string  $path
     * @return self
     */
    public static function fromPath(string $path): self
    {
        $code = file_get_contents($path);

        if ($code === false) {
            throw ParseFailed::unreadable($path);
        }

        return self::fromCode($path, $code);
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @return self
     */
    public static function fromCode(string $path, string $code): self
    {
        return new self($path, $code);
    }

    /**
     * Code a test made from a file, such as what a tool changed it into, judged under the file's own path: its tree is
     * parsed on its own and kept nowhere.
     */
    public static function fromChangedCode(string $path, string $code): self
    {
        $file = new self($path, $code);

        $file->tree = ParsedTreeCache::scratch($path, $code);

        return $file;
    }

    /**
     * Every class name the file's doc comments use, each with where it stands, read once for every rule: the one place
     * a rule's doc comments are parsed.
     *
     * @return list<NameUse>
     */
    public function docblockNames(): array
    {
        return $this->docblockNames ??= DocblockScan::of($this);
    }

    /**
     * The fully qualified names of the classes, interfaces, traits and enums the file declares, in order.
     *
     * @return list<string>
     */
    public function classNames(): array
    {
        $finder = new NodeFinder();
        $declarations = $finder->findInstanceOf($this->statements, ClassLike::class);
        $named = array_filter($declarations, self::isNamed(...));

        return array_values(array_map(self::nameOf(...), $named));
    }

    /**
     * The reflection of each class the file declares that PHP can load: the one place an architecture rule reads
     * reflection of the file's own code.
     *
     * @return list<Reflector<object>>
     */
    public function reflectors(): array
    {
        $loadable = array_filter($this->classNames(), self::isLoadable(...));

        return array_values(array_map(self::reflectionOf(...), $loadable));
    }

    /**
     * The reflection of a class the file names, such as its parent or a type it uses, when PHP can load it.
     *
     * @param  string  $class
     * @return Option<Reflector<object>>
     */
    public function reflectorOf(string $class): Option
    {
        ReadNote::addClass($class);

        return Reflector::find($class);
    }

    /**
     * The reflection of a class of the name, when PHP can load it.
     *
     * @param  string  $class
     * @return Option<Reflector<object>>
     */
    public static function findReflection(string $class): Option
    {
        ReadNote::addClass($class);

        return Reflector::find($class);
    }

    /**
     * The reflection of any class, interface, trait or enum a file's code names: the one place an architecture rule
     * reads reflection, so no rule loads or reflects code itself.
     *
     * @template U of object
     *
     * @param  class-string<U>|U  $class
     * @return Reflector<U>
     */
    public static function reflectionOf(string|object $class): Reflector
    {
        ReadNote::addClass(is_object($class) ? $class::class : $class);

        return Reflector::of($class);
    }

    /**
     * Whether a class, interface, trait or enum of the name can be loaded.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    public static function isLoadable(string $name): bool
    {
        ReadNote::addClass($name);

        return Reflector::exists($name);
    }

    /**
     * Whether a class, and not an interface, trait or enum, of the name can be loaded.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    public static function isExistingClass(string $name): bool
    {
        ReadNote::addClass($name);

        return Reflector::isExistingClass($name);
    }

    /**
     * Whether the named type is the other type or one of its subtypes.
     */
    public static function matchesType(string $name, string $type): bool
    {
        ReadNote::addClass($name);

        return Reflector::matchesType($name, $type);
    }

    /**
     * Whether the named class extends or implements the other type, without being it.
     *
     * @template S of object
     *
     * @param  string  $name
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true class-string<S> $name
     */
    public static function extendsType(string $name, string $type): bool
    {
        ReadNote::addClass($name);

        return Reflector::isStrictSubtype($name, $type);
    }

    /**
     * The text of another file a rule needs beside its own, such as a component the code names or the file of a class
     * it reads the imports of; read once a process for every rule, empty for a file that is not there.
     */
    public static function textOf(string $path): string
    {
        ReadNote::addFile($path);

        return self::$texts[$path] ??= is_file($path) ? (string) file_get_contents($path) : '';
    }

    /**
     * The files that match the pattern, as glob reads it, listed once a process for every rule.
     *
     * @param  string  $pattern
     * @return list<string>
     */
    public static function filesMatching(string $pattern): array
    {
        return self::$listings[$pattern] ??= DomainFileReader::pathsMatching($pattern);
    }

    /**
     * @param  ClassLike  $declaration
     * @return bool
     */
    private static function isNamed(ClassLike $declaration): bool
    {
        return $declaration->namespacedName !== null;
    }

    /**
     * @param  ClassLike  $declaration
     * @return string
     */
    private static function nameOf(ClassLike $declaration): string
    {
        return $declaration->namespacedName->toString();
    }
}
