<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\UnionType;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The page props the backend declares, read from source without running anything: each page class with its roots, the
 * components it names, its parent and traits, the props every page shares, and the occurrence key families the panel
 * readers register.
 */
final class PageDeclarationIndex
{
    /** Types that only say how a prop is delivered, never what it holds. */
    private const array DELIVERY_TYPES = [
        'ClosureLazy',
        'InertiaLazy',
        'InertiaDeferred',
        'OptionalProp',
        'DeferProp',
        'OnceProp',
        'MergeProp',
        'AlwaysProp',
        'LiveProp',
        'ScrollProp',
        'Optional',
        'Lazy',
    ];

    /**
     * The component methods.
     */
    private const array COMPONENT_METHODS = [
        'component',
        'tabComponentPath',
        'itemComponent',
    ];

    /**
     * The relative component.
     */
    private const string RELATIVE_COMPONENT = 'relativeComponent';

    /**
     * The occurrence methods.
     */
    private const array OCCURRENCE_METHODS = [
        'ofRecords',
        'ofPairs',
    ];

    /** The method a reader names one occurrence's key by. */
    private const string KEY_METHOD = 'keyOf';

    /** The contracts whose props every page carries, by the method that returns them. */
    private const array SHARED_PROVIDERS = [
        'SharedPageDataProvider' => 'props',
        'PagePanel' => 'properties',
    ];

    /** The middleware method whose Data, made with from(), is spread into every page's props. */
    private const string SHARE_METHOD = 'share';

    /**
     * The source markers.
     */
    private const array SOURCE_MARKERS = [
        'DataResolver',
        'COMPONENT',
        'relativeComponent(',
        'SharedPageDataProvider',
        'PagePanel',
        '->ofRecords(',
        '->ofPairs(',
        'function '.self::SHARE_METHOD.'(',
        'function '.self::KEY_METHOD.'(',
    ];

    /** A server Data class: its fields may hold the names a frontend selection reads. */
    private const string DATA_PARENT = 'Data';

    /** A prop name made from a prefix and a key, such as 'dockCards_'.$this->key. */
    private const string PREFIXED_NAME = "/'\\w+_'\\s*\\./";

    /**
     * The class line.
     */
    private const string CLASS_LINE
        = '/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|enum|trait)\s+(\w+)/m';

    /** @var array<string, list<PageRoot>> */
    private array $rootsByClass = [];

    /** @var array<string, list<string>> */
    private array $componentsByClass = [];

    /** @var array<string, string> */
    private array $parents = [];

    /** @var array<string, list<string>> */
    private array $traits = [];

    /** @var array<string, true> */
    private array $sharedClasses = [];

    /** @var array<string, string> */
    private array $families = [];

    /**
     * @var array<string, array<string, string>> the fields of each Data class by its short name, with where each is
     *                                           written
     */
    private array $dataFields = [];

    /** @var array<string, string> the key family a Data field holds, by Type.field */
    private array $fieldFamilies = [];

    /** @var array<string, string> */
    private array $classFiles = [];

    /** @var list<string> */
    private array $inventory = [];

    /** @param  list<string>  $files */
    public function __construct(array $files)
    {
        foreach ($files as $file) {
            $this->read($file);
        }

        sort($this->inventory);
    }

    /**
     * The files that declare a page root or an occurrence family: a new or removed one changes every finding.
     *
     * @return list<string>
     */
    public function inventory(): array
    {
        return $this->inventory;
    }

    /**
     * @param  string  $class
     * @return string|null
     */
    public function fileOf(string $class): string|null
    {
        return $this->classFiles[$class] ?? null;
    }

    /** Where the panel readers register the occurrence key family, such as agentBranch_. */
    public function familyAt(string $family): string|null
    {
        return $this->families[$family] ?? null;
    }

    /**
     * Where a server Data field that holds prop names is written: its key family's descriptor, or the field itself
     * for a list the server chooses; any Data class with that field for *.field.
     */
    public function dataFieldAt(string $typedField): string|null
    {
        [$type, $field] = explode('.', $typedField, 2);

        if (isset($this->fieldFamilies[$typedField])) {
            return $this->fieldFamilies[$typedField];
        }

        if ($type !== '*') {
            return $this->dataFields[$type][$field] ?? null;
        }

        foreach ($this->dataFields as $fields) {
            if (isset($fields[$field])) {
                return $fields[$field];
            }
        }

        return null;
    }

    /**
     * The roots of that name the pages can hold, with those every page shares; every page class when none of them
     * names one of the pages.
     *
     * @param  string  $name
     * @param  list<string>  $pages
     * @return list<PageRoot>
     */
    public function rootsNamed(string $name, array $pages): array
    {
        return array_values(array_filter($this->rootsOf($pages), fn (PageRoot $root) => $root->name === $name));
    }

    /**
     * The roots beside this one on the same pages that their own resolver builds.
     *
     * @param  PageRoot  $root
     * @param  list<string>  $pages
     * @return list<PageRoot>
     */
    public function siblingsOf(PageRoot $root, array $pages): array
    {
        return array_values(array_filter(
            $this->rootsOf($pages),
            fn (PageRoot $other) => $other->name !== $root->name
                && $other->resolver !== null
                && $other->resolver !== $root->resolver,
        ));
    }

    /**
     * The pages with every component the same page classes also draw, such as a task's tab drawn inside its show page.
     *
     * @param  list<string>  $pages
     * @return list<string>
     */
    public function pagesAlongside(array $pages): array
    {
        $components = array_map(
            fn (string $class) => $this->componentsByClass[$class] ?? [],
            $this->drawingClassesOf($pages),
        );

        return array_values(array_unique([...$pages, ...array_merge([], ...$components)]));
    }

    /**
     * @param  list<string>  $pages
     * @return list<PageRoot>
     */
    private function rootsOf(array $pages): array
    {
        $classes = array_unique([...$this->classesOf($pages), ...array_keys($this->sharedClasses)]);
        $withTraits = array_unique([...$classes, ...array_merge([], ...array_map($this->traitsOf(...), $classes))]);
        $roots = array_map(fn (string $class) => $this->rootsByClass[$class] ?? [], $withTraits);

        return array_merge([], ...$roots);
    }

    /** @return list<string> */
    private function traitsOf(string $class): array
    {
        return $this->traits[$class] ?? [];
    }

    /**
     * The page classes drawing one of the pages themselves or through a layout they extend, with those layouts.
     *
     * @param  list<string>  $pages
     * @return list<string>
     */
    private function classesOf(array $pages): array
    {
        $drawing = $this->drawingClassesOf($pages);

        if ($drawing === []) {
            return array_keys($this->rootsByClass);
        }

        return $drawing;
    }

    /**
     * The page classes drawing one of the pages themselves or through a layout they extend, with those layouts; none
     * for a page no class names.
     *
     * @param  list<string>  $pages
     * @return list<string>
     */
    private function drawingClassesOf(array $pages): array
    {
        $drawing = array_filter(
            array_keys($this->componentsByClass),
            fn (string $class) => array_intersect($this->componentsAbove($class), $pages) !== [],
        );

        $classes = [];

        foreach ($drawing as $class) {
            foreach ($this->lineOf($class) as $current) {
                $classes[$current] = true;
            }
        }

        return array_keys($classes);
    }

    /** @return list<string> */
    private function componentsAbove(string $class): array
    {
        $components = array_map(
            fn (string $current) => $this->componentsByClass[$current] ?? [],
            $this->lineOf($class),
        );

        return array_merge([], ...$components);
    }

    /**
     * The class and the classes it extends, nearest first.
     *
     * @param  string  $class
     * @return list<string>
     */
    private function lineOf(string $class): array
    {
        $line = [];

        for ($current = $class; $current !== null; $current = $this->parents[$current] ?? null) {
            if (in_array($current, $line, true)) {
                break;
            }

            $line[] = $current;
        }

        return $line;
    }

    /**
     * @param  string  $file
     * @return void
     */
    private function read(string $file): void
    {
        $code = (string) file_get_contents($file);

        if (preg_match(self::CLASS_LINE, $code, $match) === 1) {
            $namespace = preg_match('/^namespace\s+([\w\\\\]+);/m', $code, $found) === 1 ? $found[1].'\\' : '';

            $this->classFiles[$namespace.$match[1]] = $file;
        }

        $isPageSource = self::isPageSource($code);

        $isDataSource = str_contains($code, 'extends '.self::DATA_PARENT)
            || preg_match(self::PREFIXED_NAME, $code) === 1;

        if (! $isPageSource && ! $isDataSource) {
            return;
        }

        $parsed = ParsedFile::fromCode($file, $code);

        $this->inventory[] = $file;

        foreach (NodeIndex::findInstanceOf($parsed->statements, StaticCall::class) as $call) {
            $this->readFieldFamilies($call, $file);
        }

        foreach (NodeIndex::findInstanceOf($parsed->statements, ClassLike::class) as $class) {
            if ($class instanceof Class_ || $class instanceof Trait_) {
                $this->readDataFields($class, $file);
            }

            if ($isPageSource && ($class instanceof Class_ || $class instanceof Trait_)) {
                $this->readClass($class, $file);
            }
        }

        foreach (NodeIndex::findInstanceOf($parsed->statements, MethodCall::class) as $call) {
            $this->readFamily($call, $parsed->statements, $file);
        }
    }

    /**
     * @param  string  $code
     * @return bool
     */
    private static function isPageSource(string $code): bool
    {
        foreach (self::SOURCE_MARKERS as $marker) {
            if (str_contains($code, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Class_|Trait_  $class
     * @param  string  $file
     * @return void
     */
    private function readClass(Class_|Trait_ $class, string $file): void
    {
        $name = $class->namespacedName?->toString();

        if ($name === null) {
            return;
        }

        if ($class instanceof Class_ && $class->extends instanceof Name) {
            $this->parents[$name] = $class->extends->toString();
        }

        $this->componentsByClass[$name] = self::componentsOf($class);

        $this->traits[$name] = self::traitsUsedBy($class);

        $this->rootsByClass[$name] = [];

        foreach ($class->getProperties() as $property) {
            if (! $property->isPublic() || self::isHidden($property)) {
                continue;
            }

            foreach ($property->props as $declared) {
                $this->rootsByClass[$name][] = self::rootOf($declared->name->toString(), $property, $class, $file);
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            if ($parameter->isPublic() && ! self::isHidden($parameter) && self::nameOf($parameter) !== null) {
                $this->rootsByClass[$name][] = self::rootOf((string) self::nameOf($parameter), $parameter, $class, $file);
            }
        }

        $this->readSharedProps($class, $name, $file);
        $this->readSharedData($class);
        $this->readKeyFamily($class, $file);
    }

    /** The props a shared provider or a panel returns by name: every page carries them. */
    private function readSharedProps(Class_|Trait_ $class, string $name, string $file): void
    {
        $method = $class instanceof Class_ ? self::sharedMethodOf($class) : null;

        if ($method === null) {
            return;
        }

        $this->sharedClasses[$name] = true;

        $resolvers = self::resolverParametersOf($class);

        foreach (NodeIndex::findInstanceOf(self::reachedMethods($class, $method), Return_::class) as $return) {
            foreach ($return->expr instanceof Array_ ? $return->expr->items : [] as $item) {
                $key = self::keyOf($item, $class);

                if ($key !== null) {
                    $resolver = self::resolverIn($item->value, $resolvers);
                    $line = $item->getStartLine();

                    $this->rootsByClass[$name][] = new PageRoot($key, $name, $file, $line, $resolver, []);
                }
            }
        }
    }

    /**
     * @param  Class_  $class
     * @return ClassMethod|null
     */
    private static function sharedMethodOf(Class_ $class): ClassMethod|null
    {
        foreach ($class->implements as $contract) {
            $method = self::SHARED_PROVIDERS[$contract->getLast()] ?? null;

            if ($method !== null) {
                return $class->getMethod($method);
            }
        }

        return null;
    }

    /**
     * A method with every method of its class it calls on $this, directly or further down, such as props() spreading
     * the arrays of a few private methods.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<ClassMethod>
     */
    private static function reachedMethods(Class_ $class, ClassMethod $method): array
    {
        $reached = [$method->name->toString() => $method];
        $waiting = [$method];

        while ($waiting !== []) {
            $current = array_pop($waiting);

            foreach (NodeIndex::findInstanceOf($current->stmts ?? [], MethodCall::class) as $call) {
                $isLocal = $call->var instanceof Variable && $call->var->name === 'this';
                $name = $isLocal && $call->name instanceof Identifier ? $call->name->toString() : null;
                $called = $name === null ? null : $class->getMethod($name);

                if ($called !== null && ! isset($reached[$called->name->toString()])) {
                    $reached[$called->name->toString()] = $called;

                    $waiting[] = $called;
                }
            }
        }

        return array_values($reached);
    }

    /** The Data a share() method makes with from() and spreads into every page: its fields are shared props. */
    private function readSharedData(Class_|Trait_ $class): void
    {
        $method = $class->getMethod(self::SHARE_METHOD);

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], StaticCall::class) as $call) {
            $isFrom = $call->name instanceof Identifier && $call->name->toString() === 'from';

            if ($isFrom && $call->class instanceof Name) {
                $this->sharedClasses[$call->class->toString()] = true;
            }
        }
    }

    /**
     * @param  ArrayItem  $item
     * @param  Class_  $class
     * @return string|null
     */
    private static function keyOf(ArrayItem $item, Class_ $class): string|null
    {
        return self::textOf($item->key, [$class]);
    }

    /**
     * The text a string or a class constant holds, such as a prop key or a key family's prefix.
     *
     * @param  Node|null  $value
     * @param  list<Node>  $statements
     * @return string|null
     */
    private static function textOf(Node|null $value, array $statements): string|null
    {
        $constant = $value instanceof ClassConstFetch && $value->name instanceof Identifier ? $value->name : null;

        return match (true) {
            $value instanceof String_ => $value->value,
            $constant !== null => self::constantValue($statements, $constant->toString()),
            default => null,
        };
    }

    /**
     * The constructor parameters that hold a page resolver, by name.
     *
     * @param  Class_|Trait_  $class
     * @return array<string, class-string>
     */
    private static function resolverParametersOf(Class_|Trait_ $class): array
    {
        $resolvers = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->toString() : '';

            if (self::isResolverClass($type) && self::nameOf($parameter) !== null) {
                $resolvers[(string) self::nameOf($parameter)] = $type;
            }
        }

        return $resolvers;
    }

    /**
     * The page resolver a prop's value is built by: a resolver the class holds, or one it names.
     *
     * @param  Node  $value
     * @param  array<string, class-string>  $resolvers
     * @return class-string|null
     */
    private static function resolverIn(Node $value, array $resolvers): string|null
    {
        foreach (NodeIndex::findInstanceOf([$value], PropertyFetch::class) as $fetch) {
            $held = $fetch->name instanceof Identifier ? $resolvers[$fetch->name->toString()] ?? null : null;

            if ($held !== null) {
                return $held;
            }
        }

        return self::resolverNamedIn([$value]);
    }

    /**
     * @param  list<Node>  $nodes
     * @return class-string|null
     */
    private static function resolverNamedIn(array $nodes): string|null
    {
        foreach (NodeIndex::findInstanceOf($nodes, Node\Expr::class) as $expression) {
            $isNaming = $expression instanceof StaticCall || $expression instanceof New_;
            $named = $isNaming || $expression instanceof ClassConstFetch ? $expression->class : null;
            $class = $named instanceof Name ? $named->toString() : '';

            if (self::isResolverClass($class)) {
                return $class;
            }
        }

        return null;
    }

    /** @phpstan-assert-if-true class-string $name */
    private static function isResolverClass(string $name): bool
    {
        return str_ends_with($name, 'DataResolver') && Reflector::isExistingClass($name);
    }

    /**
     * @param  Param  $parameter
     * @return string|null
     */
    private static function nameOf(Param $parameter): string|null
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return null;
    }

    /**
     * @param  Property|Param  $declaration
     * @return bool
     */
    private static function isHidden(Property|Param $declaration): bool
    {
        foreach ($declaration->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Hidden') {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function traitsUsedBy(Class_|Trait_ $class): array
    {
        $traits = [];

        foreach ($class->stmts as $statement) {
            if ($statement instanceof TraitUse) {
                $used = array_map(fn (Name $trait) => $trait->toString(), array_values($statement->traits));

                $traits = [
                    ...$traits,
                    ...$used,
                ];
            }
        }

        return $traits;
    }

    /**
     * @param  string  $name
     * @param  Property|Param  $declaration
     * @param  Class_|Trait_  $class
     * @param  string  $file
     * @return PageRoot
     */
    private static function rootOf(
        string $name,
        Property|Param $declaration,
        Class_|Trait_ $class,
        string $file,
    ): PageRoot {
        return new PageRoot(
            name: $name,
            owner: (string) $class->namespacedName?->toString(),
            file: $file,
            line: $declaration->getStartLine(),
            resolver: self::resolverOf($declaration, $class),
            dataTypes: self::dataTypesOf($declaration->type),
        );
    }

    /**
     * The resolver its DataResolver attribute names, or for a computed prop the one its hook or the method the hook
     * calls names.
     *
     * @param  Property|Param  $declaration
     * @param  Class_|Trait_  $class
     * @return class-string|null
     */
    private static function resolverOf(Property|Param $declaration, Class_|Trait_ $class): string|null
    {
        foreach ($declaration->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;
                $isResolver = str_ends_with($attribute->name->toString(), 'DataResolver');

                if ($isResolver && $value instanceof ClassConstFetch && $value->class instanceof Name) {
                    /** @var class-string */
                    return $value->class->toString();
                }
            }
        }

        $hooks = $declaration->hooks;

        $called = array_map(
            fn (MethodCall $call) => $call->name instanceof Identifier
                ? $class->getMethod($call->name->toString())
                : null,
            NodeIndex::findInstanceOf($hooks, MethodCall::class),
        );

        return self::resolverNamedIn(array_values([...$hooks, ...array_filter($called)]));
    }

    /** @return list<string> */
    private static function dataTypesOf(Node|null $type = null): array
    {
        $types = match (true) {
            $type instanceof UnionType => $type->types,
            $type instanceof NullableType => [$type->type],
            $type === null => [],
            default => [$type],
        };

        $names = array_map(fn (Node $segment) => $segment instanceof Name ? $segment->toString() : '', $types);

        return array_values(array_filter(
            $names,
            fn (string $name) => str_contains($name, '\\')
                && ! in_array(class_basename($name), self::DELIVERY_TYPES, true),
        ));
    }

    /** @return list<string> */
    private static function componentsOf(Class_|Trait_ $class): array
    {
        $values = [];

        foreach ($class->getConstants() as $constant) {
            $values = [
                ...$values,
                ...self::componentConstants($constant),
            ];
        }

        foreach ($class->getMethods() as $method) {
            $values = [
                ...$values,
                ...self::componentReturns($method),
                ...self::relativeComponents($method),
            ];
        }

        return array_map(fn (string $value) => preg_replace('#^pages/#', '', $value) ?? $value, $values);
    }

    /** @return list<string> */
    private static function componentConstants(ClassConst $constant): array
    {
        $values = [];

        foreach ($constant->consts as $declared) {
            if ($declared->name->toString() === 'COMPONENT' && $declared->value instanceof String_) {
                $values[] = $declared->value->value;
            }
        }

        return $values;
    }

    /** @return list<string> */
    private static function componentReturns(ClassMethod $method): array
    {
        if (! in_array($method->name->toString(), self::COMPONENT_METHODS, true)) {
            return [];
        }

        $values = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Return_::class) as $return) {
            if ($return->expr instanceof String_) {
                $values[] = $return->expr->value;
            }
        }

        return $values;
    }

    /**
     * The component paths a method names through relativeComponent('...'), such as a show layout's slot.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function relativeComponents(ClassMethod $method): array
    {
        $values = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            $isNamed = $call->name instanceof Identifier && $call->name->toString() === self::RELATIVE_COMPONENT;
            $path = $isNamed && ! $call->isPartialFunctionApplication() ? ($call->getArgs()[0]->value ?? null) : null;

            if ($path instanceof String_) {
                $values[] = $path->value;
            }
        }

        return $values;
    }

    /** The fields of a server Data class, by its short name. */
    private function readDataFields(Class_|Trait_ $class, string $file): void
    {
        $isData = $class instanceof Class_ && $class->extends?->getLast() === self::DATA_PARENT;

        if (! $isData || $class->name === null) {
            return;
        }

        $type = $class->name->toString();

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            if ($parameter->isPublic() && self::nameOf($parameter) !== null) {
                $this->dataFields[$type][(string) self::nameOf($parameter)] = "{$file}:{$parameter->getStartLine()}";
            }
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->isPublic() ? $property->props : [] as $declared) {
                $this->dataFields[$type][$declared->name->toString()] = "{$file}:{$property->getStartLine()}";
            }
        }
    }

    /**
     * The key families a Data made with from() holds in its fields: ChatScrollScopeData::from(['dock' =>
     * 'dockCards_'.$this->key]) makes the dock field of every chat scope a dockCards_ name.
     */
    private function readFieldFamilies(StaticCall $call, string $file): void
    {
        $isFrom = $call->name instanceof Identifier && $call->name->toString() === 'from';
        $values = $isFrom && ! $call->isPartialFunctionApplication() ? $call->getArgs()[0]->value ?? null : null;

        if (! $isFrom || ! $call->class instanceof Name || ! $values instanceof Array_) {
            return;
        }

        foreach ($values->items as $item) {
            $prefix = $item->value instanceof Concat ? $item->value->left : null;

            if ($item->key instanceof String_ && $prefix instanceof String_ && str_ends_with($prefix->value, '_')) {
                $typedField = $call->class->getLast().'.'.$item->key->value;

                $this->fieldFamilies[$typedField] = "{$file}:{$item->getStartLine()}";

                $this->families[$prefix->value] ??= "{$file}:{$item->getStartLine()}";
            }
        }
    }

    /**
     * A key family a reader names itself through keyOf(), such as self::KEY_PREFIX.'_'.$phase.
     */
    private function readKeyFamily(Class_|Trait_ $class, string $file): void
    {
        $method = $class->getMethod(self::KEY_METHOD);

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Concat::class) as $concat) {
            $prefix = $concat->left instanceof ClassConstFetch && $concat->left->name instanceof Identifier
                ? self::constantValue([$class], $concat->left->name->toString())
                : null;

            if ($prefix !== null && $concat->right instanceof String_) {
                $this->families[$prefix.$concat->right->value] = "{$file}:{$concat->getStartLine()}";
            }
        }
    }

    /** @param  list<Node>  $statements */
    private function readFamily(MethodCall $call, array $statements, string $file): void
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';

        if (! in_array($method, self::OCCURRENCE_METHODS, true) || $call->isPartialFunctionApplication()) {
            return;
        }

        $value = self::textOf($call->getArgs()[0]->value ?? null, $statements);

        if ($value !== null) {
            $this->families["{$value}_"] = "{$file}:{$call->getStartLine()}";
        }
    }

    /** @param  list<Node>  $statements */
    private static function constantValue(array $statements, string $name): string|null
    {
        foreach (NodeIndex::findInstanceOf($statements, ClassConst::class) as $constant) {
            foreach ($constant->consts as $declared) {
                if ($declared->name->toString() === $name && $declared->value instanceof String_) {
                    return $declared->value->value;
                }
            }
        }

        return null;
    }
}
