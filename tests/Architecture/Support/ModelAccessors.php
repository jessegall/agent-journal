<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * What the model accessor rules share: which answers of a model belong in a Laravel accessor, the faults of its
 * accessors and the rewrite of an answer into one.
 */
final class ModelAccessors
{
    /** The types of a string, an int or a float, as a declaration or a documented type writes them. */
    public const string SCALAR_TYPES = '/^(string|int|float|non-falsy-string|non-empty-string|positive-int|negative-int|non-negative-int|'
        .'numeric-string|lowercase-string|int<[^>]*>)$/';

    /**
     * What an accessor's closure, or an answer that may become one, must never do: write, dispatch, run, throw, assert or
     * change the model; an accessor only reads its row.
     */
    public const string SIDE_EFFECTS = '/->(save|update|delete|forceDelete|increment|decrement|forceFill|fill|touch|push|restore|raise)\(|'
        .'\bdispatch\(|\bevent\(|->dispatch\(|->run\(|file_get_contents|file_put_contents|Process::|\bthrow\b|'
        .'\$this->assert\w*\(|self::assert\w*\(|\$this->\w+\s*(=[^=>]|\?\?=|\+=|-=|\.=)/';

    /** What a body does when it reads rows, which an accessor never does, so such an answer stays a method. */
    public const string ROW_READS = '/::query\(|->query\(|\b(self|static)::\w*[wW]here|DB::|->load(Missing|Count)?\(|'
        .'\$this->\w+\(\)->(where|get|first|sole|count|exists|pluck|latest|oldest|orderBy|find)\w*\(/';

    /** The static answers of a model that name it and read no row: its stored actor type and its link type. */
    public const array NAMING_STATICS = [
        'storedType',
        'linkType',
    ];

    /** The return types an answer keeps as a method: a question, nothing, or the model itself. */
    public const array METHOD_RETURNS = [
        'bool',
        'void',
        'never',
        'static',
        'self',
        'Attribute',
        'Builder',
    ];

    /**
     * Whether a parent, an interface or a trait of the model declares the method too, so the method answers a contract.
     */
    private static function answersAContract(string $class, string $method): bool
    {
        $type = Reflector::of($class);
        $others = [
            ...array_slice($type->lineage(), 1),
            ...$type->interfaces(),
            ...$type->allTraits(),
        ];

        return array_any($others, fn (Reflector $other) => $other->hasMethod($method));
    }

    /**
     * Whether the method reads rows: itself, through a static method of another model, or through a method of its own
     * model that does.
     *
     * @param  list<string>  $followed  the methods of the model already followed, so a loop of calls ends
     */
    private static function readsRows(string $source, string $class, Class_ $model, ClassMethod $method, array $followed): bool
    {
        $body = substr($source, $method->getStartFilePos(), $method->getEndFilePos() + 1 - $method->getStartFilePos());

        if (preg_match(self::ROW_READS, $body) === 1) {
            return true;
        }

        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($method, Node\Expr\StaticCall::class) as $call) {
            $called = $call->class instanceof Node\Name ? self::importedName($source, $call->class->toString()) : '';
            $isNaming = $call->name instanceof Node\Identifier && in_array($call->name->toString(), self::NAMING_STATICS, true);

            if (! $isNaming && $called !== $class && Reflector::exists($called) && Reflector::of($called)->isSubclassOf(Model::class)) {
                return true;
            }
        }

        $type = Reflector::of($class);

        foreach ($finder->findInstanceOf($method, Node\Expr\MethodCall::class) as $call) {
            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
            $isSelf = $call->var instanceof Node\Expr\Variable && $call->var->name === 'this';

            if (! $isSelf || in_array($name, $followed, true) || ! $type->hasMethod($name)) {
                continue;
            }

            $modelMethod = $model->getMethod($name);

            if ($modelMethod !== null && self::readsRows($source, $class, $model, $modelMethod, [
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

        preg_match('/^namespace\s+([^;]+);/m', $source, $namespace);

        return $namespace[1].'\\'.$name;
    }

    /**
     * Whether the method types the column of its own name, which an accessor of that name would hide; a cast types it.
     */
    private static function readsAccessorColumn(ClassMethod $method, string $body): bool
    {
        $column = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $method->name->toString()));

        return preg_match('/\$this->'.$column.'\b/', $body) === 1;
    }

    /**
     * Whether a public answer of the row, an accessor or a transformer, gives a model: its declared type, or an accessor's
     * documented one, names a model class.
     */
    private static function returnsModel(string $source, ClassMethod $method): bool
    {
        if (! $method->isPublic() && ! ModelSections::isAccessor($method) || $method->isStatic()) {
            return false;
        }

        $type = ModelSections::isAccessor($method) ? self::accessorTypeOf($method) : ModelSections::returnedName($method);
        $pieces = array_diff(explode('|', ltrim($type, '?')), ['null']);

        return array_any($pieces, function (string $piece) use ($source): bool {
            if (preg_match('/^\w+$/', $piece) !== 1 || in_array($piece, ['self', 'static'], true)) {
                return false;
            }

            $full = self::importedName($source, $piece);

            if (! Reflector::exists($full)) {
                return false;
            }

            return Reflector::of($full)->isSubclassOf(Model::class);
        });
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

        if (! Reflector::exists($full)) {
            return false;
        }

        $type = Reflector::of($full);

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

        if (! Reflector::exists($full)) {
            return false;
        }

        return Reflector::of($full)->backingType()->isDefined();
    }

    /**
     * Whether a model method takes nothing, changes nothing and gives a string, int, float or backed enum, so it is an
     * accessor; one that names what it throws keeps it in a method's contract, which a property read cannot carry.
     */
    private static function belongsInAccessor(string $source, string $class, Class_ $model, ClassMethod $method): bool
    {
        $returns = $method->returnType;
        $returned = $returns instanceof Node\Identifier || $returns instanceof Node\Name ? $returns->toString() : '';
        $body = substr($source, ModelSections::startOf($method), $method->getEndFilePos() + 1 - ModelSections::startOf($method));

        return $method->isPublic()
            && ! $method->isStatic()
            && ! $method->isAbstract()
            && $method->params === []
            && self::givesAccessorValue($source, $returned)
            && ! str_starts_with($method->name->toString(), '__')
            && ModelSections::sectionOf($method, $body) === 'Getters'
            && preg_match(self::SIDE_EFFECTS, $body) !== 1
            && ! self::readsRows($source, $class, $model, $method, [])
            && ! str_contains((string) $method->getDocComment()?->getText(), '@throws')
            && ! self::readsAccessorColumn($method, $body)
            && ! self::answersAContract($class, $method->name->toString());
    }

    /**
     * The faults of one model as "line<TAB>fault".
     *
     * @return list<string>
     */
    public static function accessorFaultsOf(string $source, string $class, Class_ $model): array
    {
        $faults = [];

        foreach ($model->getMethods() as $method) {
            $name = $method->name->toString();
            $body = substr($source, $method->getStartFilePos(), $method->getEndFilePos() + 1 - $method->getStartFilePos());

            if (ModelSections::isAccessor($method) && preg_match(self::SIDE_EFFECTS, $body) === 1) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} has a side effect: it writes, throws, asserts, "
                    .'dispatches or runs something, so make it a plain method';
            }

            if (ModelSections::isAccessor($method) && str_contains($body, 'withoutObjectCaching')) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} calls withoutObjectCaching, which "
                    .'App\Deprecated\Models\Support\Accessor already does';
            }

            if (ModelSections::isAccessor($method) && self::readsRows($source, $class, $model, $method, [])) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} reads rows";
            }

            if (ModelSections::isAccessor($method) && ! self::givesAccessorValue($source, self::accessorTypeOf($method))) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} gives ".self::accessorTypeOf($method)
                    .'; an accessor gives a string, int, float, backed enum or object, so make a yes or no a predicate';
            }

            if (ModelSections::isAccessor($method) && preg_match('/\bAttribute::(get|make|set)\(/', $body) === 1) {
                $faults[] = "{$method->getStartLine()}\taccessor {$name} is built with Laravel's Attribute: build it with "
                    .'App\Deprecated\Models\Support\Accessor';
            }

            $isReply = ModelSections::isAccessor($method) || (ModelSections::sectionOf($method, $body) === 'Getters' && ! ModelSections::returnsScalar($method));

            if ($isReply && self::returnsModel($source, $method)) {
                $faults[] = "{$method->getStartLine()}\tmethod {$name} gives a model; reach another model through a relation";
            }

            if (self::belongsInAccessor($source, $class, $model, $method)) {
                $faults[] = "{$method->getStartLine()}\tanswer {$name} takes nothing and gives a string, int, float, enum or"
                    .' object, so it is an accessor';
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
     * The type an accessor of the method gets and gives: its documented return type, or its declared one.
     */
    private static function returnedTypeOf(string $source, ClassMethod $method): string
    {
        $documented = (string) $method->getDocComment()?->getText();

        if (preg_match('/@return\s+(.+?)\s*$/m', $documented, $found) === 1) {
            return $found[1];
        }

        $type = $method->returnType;

        return substr($source, $type->getStartFilePos(), $type->getEndFilePos() + 1 - $type->getStartFilePos());
    }

    /**
     * The method's doc comment as the accessor's: its words kept, its @return naming the Attribute.
     */
    private static function accessorDocOf(ClassMethod $method, string $returned): string
    {
        $lines = array_values(array_filter(
            explode("\n", (string) $method->getDocComment()?->getText()),
            fn (string $line) => ! str_contains($line, '@return') && ! in_array(trim($line), ['', '/**', '*/'], true),
        ));

        while ($lines !== [] && trim(end($lines)) === '*') {
            array_pop($lines);
        }

        $words = $lines === [] ? '' : implode("\n", $lines)."\n     *\n";

        return "    /**\n{$words}     * @return Attribute<{$returned}, never>\n     */\n";
    }

    /**
     * The method's body as the closure the accessor hands to Accessor::get.
     */
    private static function accessorClosureOf(string $source, ClassMethod $method): string
    {
        $statements = $method->stmts ?? [];

        if (count($statements) === 1 && $statements[0] instanceof Return_ && $statements[0]->expr !== null) {
            $expression = $statements[0]->expr;

            return 'fn () => '.substr(
                $source,
                $expression->getStartFilePos(),
                $expression->getEndFilePos() + 1 - $expression->getStartFilePos(),
            );
        }

        $first = $statements[0];
        $lineStart = strrpos(substr($source, 0, $first->getStartFilePos()), "\n") + 1;
        $body = substr($source, $lineStart, end($statements)->getEndFilePos() + 1 - $lineStart);
        $indented = preg_replace('/^(?=.)/m', '    ', $body);

        return "function () {\n{$indented}\n        }";
    }

    /**
     * The method rewritten as a protected accessor.
     */
    private static function accessorOf(string $source, ClassMethod $method): string
    {
        $returned = self::returnedTypeOf($source, $method);

        return self::accessorDocOf($method, $returned)
            ."    protected function {$method->name->toString()}(): Attribute\n    {\n"
            .'        return Accessor::get('.self::accessorClosureOf($source, $method).");\n    }";
    }

    /**
     * The model's source with every answer that belongs in an accessor rewritten as one, last first so the offsets of
     * the others hold; the answers named in $kept, as Class::method, stay for a rewrite by hand.
     *
     * @param  list<string>  $kept
     */
    public static function withAccessors(string $source, string $class, Class_ $model, array $kept): string
    {
        $methods = array_reverse(array_filter(
            $model->getMethods(),
            fn (ClassMethod $method) => self::belongsInAccessor($source, $class, $model, $method)
                && ! in_array("{$class}::{$method->name->toString()}", $kept, true),
        ));

        foreach ($methods as $method) {
            $start = strrpos(substr($source, 0, ModelSections::startOf($method)), "\n") + 1;
            $source = substr($source, 0, $start).self::accessorOf($source, $method).substr($source, $method->getEndFilePos() + 1);
        }

        return $source;
    }

    /**
     * The full name of the class the parsed model declares.
     */
    public static function classNameOf(Class_ $model): string
    {
        return $model->namespacedName?->toString() ?? '';
    }

    /**
     * The code of a file with each answer of its models that belongs in an accessor rewritten as one, except the kept
     * ones, each as Class::method.
     *
     * @param  list<string>  $kept
     */
    public static function rewritten(string $path, string $code, array $kept): string
    {
        $count = count(self::modelsIn($path, $code));

        for ($number = 0; $number < $count; $number++) {
            $model = self::modelsIn($path, $code)[$number];
            $code = self::withAccessors($code, self::classNameOf($model), $model, $kept);
        }

        return $code;
    }

    /**
     * The model classes the code declares, as the file at the path would hold them.
     *
     * @return list<Class_>
     */
    private static function modelsIn(string $path, string $code): array
    {
        return ModelClasses::in(ParsedFile::fromCode($path, $code));
    }
}
