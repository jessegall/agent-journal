<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The page props the backend declares, read from source without running anything: each page class with its roots, the
 * components it names and its parent, and the occurrence key families the panel readers register.
 */
final class PageDeclarationIndex
{
    /** Types that only say how a prop is delivered, never what it holds. */
    private const array DELIVERY_TYPES = [
        'ClosureLazy', 'InertiaLazy', 'InertiaDeferred', 'OptionalProp', 'DeferProp', 'OnceProp', 'MergeProp',
        'AlwaysProp', 'LiveProp', 'ScrollProp', 'Optional', 'Lazy',
    ];

    private const array COMPONENT_METHODS = ['component', 'tabComponentPath'];

    private const array OCCURRENCE_METHODS = ['ofRecords', 'ofPairs'];

    private const string CLASS_LINE = '/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|enum|trait)\s+(\w+)/m';

    /** @var array<string, list<PageRoot>> */
    private array $rootsByClass = [];

    /** @var array<string, list<string>> */
    private array $componentsByClass = [];

    /** @var array<string, string> */
    private array $parents = [];

    /** @var array<string, string> */
    private array $families = [];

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
     * The roots of that name the pages can hold; every page class when none of them names one of the pages.
     *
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
     * @param  list<string>  $pages
     * @return list<PageRoot>
     */
    private function rootsOf(array $pages): array
    {
        $classes = $this->classesOf($pages);
        $roots = array_map(fn (string $class) => $this->rootsByClass[$class] ?? [], $classes);

        return array_merge(...$roots);
    }

    /**
     * The page classes drawing one of the pages, with the layouts they extend.
     *
     * @param  list<string>  $pages
     * @return list<string>
     */
    private function classesOf(array $pages): array
    {
        $drawing = array_keys(array_filter(
            $this->componentsByClass,
            fn (array $components) => array_intersect($components, $pages) !== [],
        ));

        if ($drawing === []) {
            return array_keys($this->rootsByClass);
        }

        $classes = [];

        foreach ($drawing as $class) {
            for ($current = $class; $current !== null; $current = $this->parents[$current] ?? null) {
                $classes[$current] = true;
            }
        }

        return array_keys($classes);
    }

    private function read(string $file): void
    {
        $code = (string) file_get_contents($file);

        if (preg_match(self::CLASS_LINE, $code, $match) === 1) {
            $namespace = preg_match('/^namespace\s+([\w\\\\]+);/m', $code, $found) === 1 ? $found[1].'\\' : '';
            $this->classFiles[$namespace.$match[1]] = $file;
        }

        $isPageSource = str_contains($code, 'DataResolver(') || str_contains($code, 'COMPONENT');
        $isPanelSource = str_contains($code, '->ofRecords(') || str_contains($code, '->ofPairs(');

        if (! $isPageSource && ! $isPanelSource) {
            return;
        }

        $parsed = ParsedFile::fromCode($file, $code);
        $this->inventory[] = $file;

        foreach (NodeIndex::findInstanceOf($parsed->statements, Class_::class) as $class) {
            $this->readClass($class, $file);
        }

        foreach (NodeIndex::findInstanceOf($parsed->statements, MethodCall::class) as $call) {
            $this->readFamily($call, $parsed->statements, $file);
        }
    }

    private function readClass(Class_ $class, string $file): void
    {
        $name = $class->namespacedName?->toString();

        if ($name === null) {
            return;
        }

        if ($class->extends instanceof Name) {
            $this->parents[$name] = $class->extends->toString();
        }

        $this->componentsByClass[$name] = self::componentsOf($class);
        $this->rootsByClass[$name] = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $this->rootsByClass[$name][] = self::rootOf($declared->name->toString(), $property, $name, $file);
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $param) {
            if ($param->flags !== 0 && $param->var instanceof Node\Expr\Variable && is_string($param->var->name)) {
                $this->rootsByClass[$name][] = self::rootOf($param->var->name, $param, $name, $file);
            }
        }
    }

    private static function rootOf(string $name, Property|Param $declaration, string $owner, string $file): PageRoot
    {
        return new PageRoot(
            name: $name,
            owner: $owner,
            file: $file,
            line: $declaration->getStartLine(),
            resolver: self::resolverOf($declaration),
            dataTypes: self::dataTypesOf($declaration->type),
        );
    }

    /** @return class-string|null */
    private static function resolverOf(Property|Param $declaration): string|null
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

        return null;
    }

    /** @return list<string> */
    private static function dataTypesOf(Node|null $type): array
    {
        $types = match (true) {
            $type instanceof UnionType => $type->types,
            $type instanceof NullableType => [$type->type],
            $type === null => [],
            default => [$type],
        };
        $names = array_map(fn (Node $part) => $part instanceof Name ? $part->toString() : '', $types);

        return array_values(array_filter(
            $names,
            fn (string $name) => str_contains($name, '\\') && ! in_array(class_basename($name), self::DELIVERY_TYPES, true),
        ));
    }

    /** @return list<string> */
    private static function componentsOf(Class_ $class): array
    {
        $values = [];

        foreach ($class->getConstants() as $constant) {
            $values = [...$values, ...self::componentConstants($constant)];
        }

        foreach ($class->getMethods() as $method) {
            $values = [...$values, ...self::componentReturns($method)];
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

    /** @param  list<Node>  $statements */
    private function readFamily(MethodCall $call, array $statements, string $file): void
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';

        if (! in_array($method, self::OCCURRENCE_METHODS, true) || $call->isFirstClassCallable()) {
            return;
        }

        $prefix = $call->getArgs()[0]->value ?? null;

        $value = match (true) {
            $prefix instanceof String_ => $prefix->value,
            $prefix instanceof ClassConstFetch && $prefix->name instanceof Identifier => self::constantValue($statements, $prefix->name->toString()),
            default => null,
        };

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
