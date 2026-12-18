<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Unset_;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Code that redoes by hand what a Spatie Data declares, at the node doing the work: (1) adding to an exported array,
 * (2) removing exported keys, (3) a lazy value whose read already ran, (4) an empty literal for an Optional field and
 * (5) a conversion its cast already does. Collections, value constructors and renames belong to their own scans.
 *
 * @implements FileScan<int>
 */
final readonly class DataFeatureScan implements FileScan
{
    /**
     * The lazy factories.
     */
    private const array LAZY_FACTORIES = [
        Lazy::class => [
            'create',
            'inertia',
            'closure',
            'when',
            'whenLoaded',
        ],
        Inertia::class => [
            'optional',
            'defer',
            'once',
            'merge',
            'deepMerge',
        ],
    ];

    /**
     * The key removers.
     */
    private const array KEY_REMOVERS = [
        'array_diff_key',
        'array_intersect_key',
        'array_filter',
    ];

    /**
     * The arr key removers.
     */
    private const array ARR_KEY_REMOVERS = [
        'except',
        'only',
        'forget',
    ];

    /**
     * The enum conversions.
     */
    private const array ENUM_CONVERSIONS = [
        'from',
        'tryFrom',
    ];

    /**
     * The date conversions.
     */
    private const array DATE_CONVERSIONS = [
        'parse',
        'createFromFormat',
        'make',
        'instance',
        'createFromInterface',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'data-features-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $lines = [];

        $methods = NodeIndex::findInstanceOf($file->statements, ClassMethod::class);
        $functions = NodeIndex::findInstanceOf($file->statements, Function_::class);

        foreach ([
            ...$methods,
            ...$functions,
        ] as $function) {
            array_push($lines, ...self::faultLinesOf($function));
        }

        $lines = array_values(array_unique($lines));

        sort($lines);

        return $lines;
    }

    /**
     * @param  ClassMethod|Function_  $function
     * @return list<int>
     */
    private static function faultLinesOf(ClassMethod|Function_ $function): array
    {
        $body = $function->getStmts() ?? [];
        $exported = self::exportedVariables($function, $body);

        return [
            ...self::appendLines($function, $body),
            ...self::removalLines($function, $body, $exported),
            ...self::eagerLazyLines($body),
            ...self::fromCallLines($body),
        ];
    }

    /**
     * (1) An array that spreads a Data's toArray() beside more items, or array_merge over one.
     *
     * @param  ClassMethod|Function_  $function
     * @param  array<Node>  $body
     * @return list<int>
     */
    private static function appendLines(ClassMethod|Function_ $function, array $body): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($body, Array_::class) as $array) {
            if (count($array->items) > 1 && self::spreadsExport($function, $array)) {
                $lines[] = $array->getStartLine();
            }
        }

        foreach (NodeIndex::findInstanceOf($body, FuncCall::class) as $call) {
            if (self::isFunctionNamed($call, 'array_merge') && self::hasExportArgument($function, $call)) {
                $lines[] = $call->getStartLine();
            }
        }

        return $lines;
    }

    /**
     * (2) An exported array whose keys are unset or filtered afterwards.
     *
     * @param  ClassMethod|Function_  $function
     * @param  array<Node>  $body
     * @param  list<string>  $exported
     * @return list<int>
     */
    private static function removalLines(ClassMethod|Function_ $function, array $body, array $exported): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($body, Unset_::class) as $unset) {
            foreach ($unset->vars as $removed) {
                if ($removed instanceof ArrayDimFetch && self::isVariableIn($removed->var, $exported)) {
                    $lines[] = $unset->getStartLine();
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($body, Expr::class) as $call) {
            if (self::isKeyRemoval($call) && self::removesFromExport($function, $call, $exported)) {
                $lines[] = $call->getStartLine();
            }
        }

        return $lines;
    }

    /**
     * (3) A lazy declaration whose callback only hands back a variable the method already read.
     *
     * @param  array<Node>  $body
     * @return list<int>
     */
    private static function eagerLazyLines(array $body): array
    {
        $reads = self::readAssignments($body);
        $lines = [];

        foreach (NodeIndex::findInstanceOf($body, StaticCall::class) as $call) {
            $captured = self::capturedVariable($call);

            if ($captured !== null && array_key_exists($captured, $reads)) {
                $lines[] = $reads[$captured];
            }
        }

        return $lines;
    }

    /**
     * (4) and (5): a Data built from an array that fills an Optional field with an empty literal, or converts a value
     * its declared type already casts.
     *
     * @param  array<Node>  $body
     * @return list<int>
     */
    private static function fromCallLines(array $body): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($body, StaticCall::class) as $call) {
            $parameters = self::fromParameters($call);

            foreach (self::keyedItems($call) as $key => $item) {
                if (! array_key_exists($key, $parameters)) {
                    continue;
                }

                if (self::isMarkerFor($item->value, $parameters[$key])) {
                    $lines[] = $item->getStartLine();
                }

                if (self::isCastRepeatedFor($item->value, $parameters[$key])) {
                    $lines[] = $item->getStartLine();
                }
            }
        }

        return $lines;
    }

    /**
     * @param  ClassMethod|Function_  $function
     * @param  Array_  $array
     * @return bool
     */
    private static function spreadsExport(ClassMethod|Function_ $function, Array_ $array): bool
    {
        foreach ($array->items as $item) {
            if ($item->unpack && self::isExportCall($function, $item->value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  ClassMethod|Function_  $function
     * @param  FuncCall  $call
     * @return bool
     */
    private static function hasExportArgument(ClassMethod|Function_ $function, FuncCall $call): bool
    {
        foreach (self::argumentsOf($call) as $argument) {
            if (self::isExportCall($function, $argument->value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A toArray() of a value typed as a Data: a typed parameter, $this inside a Data, or a Data just made.
     */
    private static function isExportCall(ClassMethod|Function_ $function, Expr $expression): bool
    {
        if (! $expression instanceof MethodCall || ! self::isIdentifier($expression->name, 'toArray')) {
            return false;
        }

        $receiver = $expression->var;

        if ($receiver instanceof Variable && $receiver->name === 'this') {
            return self::isData(self::enclosingClassName($function));
        }

        if ($receiver instanceof Variable && is_string($receiver->name)) {
            return self::isData(self::parameterClassName($function, $receiver->name));
        }

        return $receiver instanceof StaticCall && $receiver->class instanceof Name
            && self::isData($receiver->class->toString());
    }

    /**
     * The variables the method fills with a Data's toArray().
     *
     * @param  ClassMethod|Function_  $function
     * @param  array<Node>  $body
     * @return list<string>
     */
    private static function exportedVariables(ClassMethod|Function_ $function, array $body): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($body, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name)
                && self::isExportCall($function, $assign->expr)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
    }

    /**
     * @param  Expr  $call
     * @return bool
     */
    private static function isKeyRemoval(Expr $call): bool
    {
        if ($call instanceof FuncCall) {
            return $call->name instanceof Name && in_array($call->name->toLowerString(), self::KEY_REMOVERS, true);
        }

        return $call instanceof StaticCall && $call->class instanceof Name && $call->class->toString() === Arr::class
            && $call->name instanceof Identifier && in_array($call->name->toString(), self::ARR_KEY_REMOVERS, true);
    }

    /**
     * @param  ClassMethod|Function_  $function
     * @param  Expr  $call
     * @param  list<string>  $exported
     * @return bool
     */
    private static function removesFromExport(ClassMethod|Function_ $function, Expr $call, array $exported): bool
    {
        if (! $call instanceof FuncCall && ! $call instanceof StaticCall) {
            return false;
        }

        $first = self::argumentsOf($call)[0] ?? null;

        if ($first === null) {
            return false;
        }

        return self::isExportCall($function, $first->value) || self::isVariableIn($first->value, $exported);
    }

    /**
     * @param  Expr  $expression
     * @param  list<string>  $names
     * @return bool
     */
    private static function isVariableIn(Expr $expression, array $names): bool
    {
        return $expression instanceof Variable && is_string($expression->name)
            && in_array($expression->name, $names, true);
    }

    /**
     * The line of each variable the method assigns from a call: a query, a read or a resolve that already ran.
     *
     * @param  array<Node>  $body
     * @return array<string, int>
     */
    private static function readAssignments(array $body): array
    {
        $reads = [];

        foreach (NodeIndex::findInstanceOf($body, Assign::class) as $assign) {
            if (! $assign->var instanceof Variable || ! is_string($assign->var->name)) {
                continue;
            }

            if (self::isCall($assign->expr)) {
                $reads[$assign->var->name] = $assign->getStartLine();
            }
        }

        return $reads;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function isCall(Expr $expression): bool
    {
        return $expression instanceof MethodCall || $expression instanceof StaticCall
            || $expression instanceof FuncCall;
    }

    /**
     * The variable a lazy declaration's callback only hands back, when the call is one of the lazy factories.
     */
    private static function capturedVariable(StaticCall $call): string|null
    {
        if (! self::isLazyFactory($call)) {
            return null;
        }

        $callback = self::argumentsOf($call)[0]->value ?? null;
        $returned = self::returnedExpression($callback);

        if ($returned instanceof Variable && is_string($returned->name)) {
            return $returned->name;
        }

        return null;
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    private static function isLazyFactory(StaticCall $call): bool
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
            return false;
        }

        $methods = self::LAZY_FACTORIES[$call->class->toString()] ?? [];

        return in_array($call->name->toString(), $methods, true);
    }

    /**
     * @param  mixed  $callback
     * @return Expr|null
     */
    private static function returnedExpression(mixed $callback): Expr|null
    {
        if ($callback instanceof ArrowFunction) {
            return $callback->expr;
        }

        if (! $callback instanceof Closure || count($callback->stmts) !== 1) {
            return null;
        }

        $statement = $callback->stmts[0];

        if ($statement instanceof Return_) {
            return $statement->expr;
        }

        return null;
    }

    /**
     * The constructor parameters by name of the Data a ::from([...]) call builds.
     *
     * @param  StaticCall  $call
     * @return array<string, ReflectedParameter>
     */
    private static function fromParameters(StaticCall $call): array
    {
        if (! $call->class instanceof Name || ! self::isIdentifier($call->name, 'from')) {
            return [];
        }

        $class = $call->class->toString();

        if (! self::isData($class)) {
            return [];
        }

        $parameters = [];

        $declared = Reflector::of($class)->constructor()
            ->map(fn (ReflectedMethod $constructor) => $constructor->parameters())
            ->getOrElse([]);

        foreach ($declared as $parameter) {
            $parameters[$parameter->name()] = $parameter;
        }

        return $parameters;
    }

    /**
     * The arguments of a call; a first-class callable such as strlen(...) has none.
     *
     * @param  CallLike  $call
     * @return list<Arg>
     */
    private static function argumentsOf(CallLike $call): array
    {
        if ($call->isPartialFunctionApplication()) {
            return [];
        }

        return array_values($call->getArgs());
    }

    /**
     * @param  StaticCall  $call
     * @return array<string, ArrayItem>
     */
    private static function keyedItems(StaticCall $call): array
    {
        $array = self::argumentsOf($call)[0]->value ?? null;

        if (! $array instanceof Array_) {
            return [];
        }

        $items = [];

        foreach ($array->items as $item) {
            if ($item->key instanceof String_) {
                $items[$item->key->value] = $item;
            }
        }

        return $items;
    }

    /**
     * @param  Expr  $value
     * @param  ReflectedParameter  $parameter
     * @return bool
     */
    private static function isMarkerFor(Expr $value, ReflectedParameter $parameter): bool
    {
        $types = self::typeNames($parameter);

        if (! in_array(Optional::class, $types, true)) {
            return false;
        }

        if ($value instanceof ConstFetch && $value->name->toLowerString() === 'null') {
            return ! $parameter->allowsNull();
        }

        $isEmptyText = $value instanceof String_ && $value->value === '';

        return $isEmptyText || ($value instanceof Array_ && $value->items === []);
    }

    /**
     * @param  Expr  $value
     * @param  ReflectedParameter  $parameter
     * @return bool
     */
    private static function isCastRepeatedFor(Expr $value, ReflectedParameter $parameter): bool
    {
        $converted = self::convertedClass($value);

        if ($converted === null) {
            return false;
        }

        foreach (self::typeNames($parameter) as $type) {
            if (self::isCastType($type) && (Reflector::matchesType($converted, $type) || Reflector::matchesType($type, $converted))) {
                return true;
            }
        }

        return false;
    }

    /**
     * The class a value is converted into by hand: Enum::from(), a date's parse() or a new date.
     */
    private static function convertedClass(Expr $value): string|null
    {
        if ($value instanceof New_ && $value->class instanceof Name) {
            if (self::isDate($value->class->toString())) {
                return $value->class->toString();
            }

            return null;
        }

        if (! $value instanceof StaticCall || ! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return null;
        }

        $class = $value->class->toString();
        $method = $value->name->toString();
        $isEnumConversion = self::isEnum($class) && in_array($method, self::ENUM_CONVERSIONS, true);
        $isDateConversion = self::isDate($class) && in_array($method, self::DATE_CONVERSIONS, true);

        if ($isEnumConversion || $isDateConversion) {
            return $class;
        }

        return null;
    }

    /**
     * @param  string  $type
     * @return bool
     */
    private static function isCastType(string $type): bool
    {
        return self::isEnum($type) || self::isDate($type);
    }

    /**
     * @param  string  $class
     * @return bool
     */
    private static function isEnum(string $class): bool
    {
        return ParsedFile::isLoadable($class) && Reflector::matchesType($class, BackedEnum::class);
    }

    /**
     * @param  string  $class
     * @return bool
     */
    private static function isDate(string $class): bool
    {
        return ParsedFile::isLoadable($class) && Reflector::matchesType($class, DateTimeInterface::class);
    }

    /**
     * @param  ReflectedParameter  $parameter
     * @return list<string>
     */
    private static function typeNames(ReflectedParameter $parameter): array
    {
        return $parameter->type()->map(fn (DeclaredType $type) => $type->names())->getOrElse([]);
    }

    /** @phpstan-assert-if-true class-string $class */
    private static function isData(string|null $class = null): bool
    {
        return $class !== null && ParsedFile::isExistingClass($class)
            && ParsedFile::matchesType($class, BaseData::class);
    }

    /**
     * @param  ClassMethod|Function_  $function
     * @param  string  $variable
     * @return string|null
     */
    private static function parameterClassName(ClassMethod|Function_ $function, string $variable): string|null
    {
        foreach ($function->getParams() as $parameter) {
            $isNamed = $parameter->var instanceof Variable && $parameter->var->name === $variable;

            if ($isNamed && $parameter->type instanceof Name) {
                return $parameter->type->toString();
            }
        }

        return null;
    }

    /**
     * @param  FunctionLike  $function
     * @return string|null
     */
    private static function enclosingClassName(FunctionLike $function): string|null
    {
        $parent = $function->getAttribute('parent');

        if ($parent instanceof Class_ && $parent->namespacedName !== null) {
            return $parent->namespacedName->toString();
        }

        return null;
    }

    /**
     * @param  FuncCall  $call
     * @param  string  $name
     * @return bool
     */
    private static function isFunctionNamed(FuncCall $call, string $name): bool
    {
        return $call->name instanceof Name && $call->name->toLowerString() === $name;
    }

    /**
     * @param  mixed  $name
     * @param  string  $expected
     * @return bool
     */
    private static function isIdentifier(mixed $name, string $expected): bool
    {
        return $name instanceof Identifier && $name->toString() === $expected;
    }
}
