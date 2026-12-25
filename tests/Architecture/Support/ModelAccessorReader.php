<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What the model accessor rules share: which answers of a model belong in a Laravel accessor, the faults of its
 * accessors and the rewrite of an answer into one.
 */
final class ModelAccessorReader
{
    /**
     * The types of a string, an int or a float, as a declaration or a documented type writes them.
     */
    public const string SCALAR_TYPES = '/^(string|int|float|non-falsy-string|non-empty-string|positive-int|negative-int|non-negative-int|'
        .'numeric-string|lowercase-string|int<[^>]*>)$/';

    /**
     * What an accessor's closure, or an answer that may become one, must never do: write, dispatch, run, throw, assert or
     * change the model; an accessor only reads its row.
     */
    public const string SIDE_EFFECTS = '/->(save|update|delete|forceDelete|increment|decrement|forceFill|fill|touch|push|restore|raise)\(|'
        .'\bdispatch\(|\bevent\(|->dispatch\(|->run\(|file_get_contents|file_put_contents|Process::|\bthrow\b|'
        .'\$this->assert\w*\(|self::assert\w*\(|\$this->\w+\s*(=[^=>]|\?\?=|\+=|-=|\.=)/';

    /**
     * What a body does when it reads rows, which an accessor never does, so such an answer stays a method.
     */
    public const string ITEM_READS = '/::query\(|->query\(|\b(self|static)::\w*[wW]here|DB::|->load(Missing|Count)?\(|'
        .'\$this->\w+\(\)->(where|get|first|sole|count|exists|pluck|latest|oldest|orderBy|find)\w*\(/';

    /**
     * The static answers of a model that name it and read no row: its stored actor type and its link type.
     */
    public const array NAMING_STATICS = ['storedType', 'linkType'];

    /**
     * Whether the method reads rows: itself, through a static method of another model, or through a method of its own
     * model that does.
     *
     * @param  string  $source
     * @param  string  $class
     * @param  Class_  $model
     * @param  ClassMethod  $method
     * @param  list<string>  $followed  the methods of the model already followed, so a loop of calls ends
     * @return bool
     */
    private static function readsItems(
        string $source,
        string $class,
        Class_ $model,
        ClassMethod $method,
        array $followed,
    ): bool {
        $body = substr($source, $method->getStartFilePos(), $method->getEndFilePos() + 1 - $method->getStartFilePos());

        if (preg_match(self::ITEM_READS, $body) === 1) {
            return true;
        }

        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($method, Node\Expr\StaticCall::class) as $call) {
            $called = $call->class instanceof Node\Name ? self::importedName($source, $call->class->toString()) : '';
            $isNaming = $call->name instanceof Node\Identifier && in_array($call->name->toString(), self::NAMING_STATICS, true);

            if (
                ! $isNaming
                && $called !== $class
                && ParsedFile::isLoadable($called)
                && ParsedFile::reflectionOf($called)->isSubclassOf(Model::class)
            ) {
                return true;
            }
        }

        foreach ($finder->findInstanceOf($method, Node\Expr\MethodCall::class) as $call) {
            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
            $isSelf = $call->var instanceof Node\Expr\Variable && $call->var->name === 'this';

            if (! $isSelf || in_array($name, $followed, true)) {
                continue;
            }

            $modelMethod = $model->getMethod($name);

            if ($modelMethod !== null && self::readsItems($source, $class, $model, $modelMethod, [
                ...$followed,
                $method->name->toString(),
            ])) {
                return true;
            }
        }

        return false;
    }

    /**
     * The full name a short class name in the source stands for, by its use lines or its namespace.
     */
    private static function importedName(string $source, string $name): string
    {
        $short = explode('\\', $name)[0];

        if (preg_match('/^use ((?:[\w\\\\]+\\\\)?'.preg_quote($short, '/').');/m', $source, $imported) === 1) {
            return $imported[1].substr($name, strlen($short));
        }

        $isNamespaced = preg_match('/^namespace\s+([^;]+);/m', $source, $namespace) === 1;

        if ($isNamespaced) {
            return $namespace[1].'\\'.$name;
        }

        return $name;
    }

    /**
     * Whether a type is one an accessor may give: a string, an int, a float, a backed enum or an object that is no model
     *; a bool is a predicate's, another model a relation's, and an array belongs
     * in Data.
     */
    private static function givesAccessorValue(string $source, string $type): bool
    {
        $pieces = array_diff(explode('|', ltrim($type, '?')), ['null']);

        return $pieces !== [] && array_all(
            $pieces,
            fn (string $piece) => self::isScalarPiece($source, $piece) || self::isObjectPiece($source, $piece),
        );
    }

    /**
     * Whether one part of a type names a class or interface that is no model, as a property read may give.
     */
    private static function isObjectPiece(string $source, string $piece): bool
    {
        if (preg_match('/^\\\\?[A-Z][\\w\\\\]*(<.*>)?$/', $piece) !== 1) {
            return false;
        }

        $full = self::importedName($source, preg_replace('/<.*$/', '', ltrim($piece, '\\')));

        if (! ParsedFile::isLoadable($full)) {
            return false;
        }

        $type = ParsedFile::reflectionOf($full);

        return ! $type->isTrait() && ! $type->isEnum() && ! $type->isSubclassOf(Model::class);
    }

    /**
     * Whether one part of a type is a scalar, a backed enum or one case of a backed enum.
     */
    private static function isScalarPiece(string $source, string $piece): bool
    {
        // A refined string such as lowercase-string&non-falsy-string is a string still.
        if (str_contains($piece, '&')) {
            return array_all(explode('&', $piece), fn (string $refined) => preg_match(self::SCALAR_TYPES, $refined) === 1);
        }

        if (preg_match(self::SCALAR_TYPES, $piece) === 1) {
            return true;
        }

        if (preg_match('/^(\w+)(::\w+)?$/', $piece, $enum) !== 1) {
            return false;
        }

        $full = self::importedName($source, $enum[1]);

        if (! ParsedFile::isLoadable($full)) {
            return false;
        }

        return ParsedFile::reflectionOf($full)->backingType()->isDefined();
    }

    /**
     * The faults of one model as "line<TAB>fault".
     *
     * @param  string  $source
     * @param  string  $class
     * @param  Class_  $model
     * @return list<string>
     */
    public static function accessorFaultsOf(string $source, string $class, Class_ $model): array
    {
        $faults = [];

        foreach ($model->getMethods() as $method) {
            $name = $method->name->toString();
            $body = substr($source, $method->getStartFilePos(), $method->getEndFilePos() + 1 - $method->getStartFilePos());

            if (ModelSectionReader::isAccessor($method) && preg_match(self::SIDE_EFFECTS, $body) === 1) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} has a side effect: it writes, throws, asserts, "
                    .'dispatches or runs something, so make it a plain method';
            }

            if (ModelSectionReader::isAccessor($method) && self::readsItems($source, $class, $model, $method, [])) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} reads rows";
            }

            if (
                ModelSectionReader::isAccessor($method)
                && ! self::givesAccessorValue($source, self::accessorTypeOf($method))
            ) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} gives ".self::accessorTypeOf($method)
                    .'; an accessor gives a string, int, float, backed enum or object, so make a yes or no a predicate';
            }
        }

        return $faults;
    }

    /**
     * The type an accessor gives, from its documented Attribute<type, never>; mixed when it documents none.
     */
    private static function accessorTypeOf(ClassMethod $method): string
    {
        $documented = (string) $method->getDocComment()?->getText();

        if (preg_match('/@return\s+Attribute<(.+), never>/', $documented, $found) === 1) {
            return trim($found[1]);
        }

        return 'mixed';
    }

    /**
     * The full name of the class the parsed model declares.
     */
    public static function classNameOf(Class_ $model): string
    {
        return $model->namespacedName?->toString() ?? '';
    }
}
