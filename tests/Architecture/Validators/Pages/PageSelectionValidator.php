<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each partial selection the frontend makes (a reload's only list, a Deferred or WhenVisible data, a useProp key) matched
 * to the props of the page objects that draw its page: a prop no page sends, a dotted key into a prop that is built whole,
 * a selected prop whose resolver also builds a sibling, and a prop loaded beside others that no file of the page reads.
 *
 * @extends CodeValidator<array<string, mixed>>
 */
final readonly class PageSelectionValidator extends CodeValidator
{
    /**
     * The unknown key.
     */
    private const string UNKNOWN_KEY = 'unknown key';

    /**
     * The dotted object.
     */
    private const string DOTTED_OBJECT = 'dotted selection builds its whole root';

    /**
     * The sibling read.
     */
    private const string SIBLING_READ = 'selected resolver also builds a sibling';

    /**
     * The excess selection.
     */
    private const string EXCESS_SELECTION = 'selection loads a prop no file of its pages reads';

    /**
     * The page object.
     */
    private const string PAGE_OBJECT = 'App\Http\Pages\PageObject';

    /**
     * The app context.
     */
    private const string APP_CONTEXT = 'App\Http\AppContext\AppContextData';

    /**
     * The interface of a class that gives props every page shares.
     */
    private const string SHARED_PROPS = 'Inertia\ProvidesInertiaProperties';

    /**
     * The all pages.
     */
    private const string ALL_PAGES = '*';

    /**
     * The prop types whose value is read only when Inertia asks for it.
     */
    private const array LAZY_TYPES = [
        'Spatie\LaravelData\Support\Lazy\ClosureLazy',
        'Inertia\OptionalProp',
        'Inertia\DeferProp',
        'Inertia\OnceProp',
        'Inertia\AlwaysProp',
        'Inertia\LiveProp',
        'Inertia\ScrollProp',
    ];

    /**
     * The skipped folders.
     */
    private const array SKIPPED_FOLDERS = [
        'node_modules',
        'vendor',
        'generated',
        'actions',
        'routes',
        'wayfinder',
        'testing',
    ];

    /**
     * The reload list.
     */
    private const string RELOAD_LIST = '/(?<![\w-])(only|except)(?:\s*:\s*|=")\s*\[([^\]]*)\]/';

    /**
     * The data attribute.
     */
    private const string DATA_ATTRIBUTE = '/<(?:Deferred|WhenVisible|InfiniteScroll)\b[^>]*?\s(:?)data="([^"]*)"/';

    /**
     * The property reader.
     */
    private const string PROPERTY_READER = '/\buseProp(?:<[^>()]*>)?\(\s*["\']([\w$.]+)["\']/';

    /**
     * The string literal.
     */
    private const string STRING_LITERAL = '/(["\'])([A-Za-z_$][\w$.]*)\1/';

    /**
     * The word.
     */
    private const string WORD = '/[A-Za-z_$][\w$-]*/';

    /**
     * The page path.
     */
    private const string PAGE_PATH = '~resources/js/pages/(.+)$~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-selections:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.vue',
            '*.ts',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            base_path('resources/js'),
            ...self::domainFolders('resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Select only the props a page sends and the data a step needs: name a prop of the page object, select its '
            .'root rather than a dotted key, and load beside it only what the same files read.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ltrim(substr($file->path, strlen(base_path())), '/');

        if (str_ends_with($path, '.php')) {
            return self::classFacts($file, $path);
        }

        return self::frontendFacts($file, $path);
    }

    /**
     * Each selection that breaks the rule, at its line.
     *
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $classes = self::classesByName($all);
        $targets = self::targetsOf($classes);
        $shared = self::sharedPropsOf($classes);
        $reads = array_values(array_filter($all, static fn (array $fact): bool => $fact['kind'] === 'reads'));
        $findings = [];

        foreach (array_filter($all, static fn (array $fact): bool => $fact['kind'] === 'selection') as $selection) {
            $pages = array_filter($targets, static fn (array $target): bool => self::covers($selection['scope'], $target['component']));
            $declared = [...$shared];

            foreach ($pages as $page) {
                $declared = [
                    ...$declared,
                    ...self::propsOf($page['name'], $classes),
                ];
            }

            $findings = [
                ...$findings,
                ...$this->selectionFindings($selection, $declared, $classes, $reads),
            ];
        }

        $findings = array_values(array_unique($findings));

        sort($findings);

        return $findings;
    }

    /**
     * The facts of the classes a PHP file declares: their parent, component and public props.
     *
     * @param  ParsedFile  $file
     * @param  string  $path
     * @return list<array<string, mixed>>
     */
    private static function classFacts(ParsedFile $file, string $path): array
    {
        $facts = [];

        $declarations = [
            ...NodeIndex::findInstanceOf($file->statements, Class_::class),
            ...NodeIndex::findInstanceOf($file->statements, Trait_::class),
        ];

        foreach ($declarations as $class) {
            $name = $class->namespacedName?->toString();
            $component = $class instanceof Class_ ? self::componentOf($class) : null;
            $props = self::propsDeclaredBy($class);
            $parent = $class instanceof Class_ ? $class->extends : null;
            $traits = self::traitsOf($class);

            $isUnrelated = $component === null && $props === [] && $parent === null && $traits === [] && ! self::isResolver((string) $name);

            if ($name === null || $isUnrelated) {
                continue;
            }

            $facts[] = [
                'kind' => 'class',
                'name' => $name,
                'parent' => $parent?->toString(),
                'traits' => $traits,
                'isShared' => $class instanceof Class_ && self::isSharedProps($class),
                'component' => $component,
                'props' => $props,
                'uses' => self::isResolver($name) ? self::namesUsedBy($file) : [],
                'path' => $path,
            ];
        }

        return $facts;
    }

    /**
     * The traits the class uses, by their full names.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function traitsOf(ClassLike $class): array
    {
        $names = [];

        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $names[] = $trait->toString();
            }
        }

        return $names;
    }

    /**
     * Whether the class gives props every page shares, as a domain's shared props do.
     */
    private static function isSharedProps(Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->toString() === self::SHARED_PROPS) {
                return true;
            }
        }

        return false;
    }

    /**
     * The props every page shares: the app context's and those of each class that gives shared props.
     *
     * @param  array<string, array<string, mixed>>  $classes
     * @return array<string, array{isLazy: bool, resolver: string|null, owner: string}>
     */
    private static function sharedPropsOf(array $classes): array
    {
        $shared = self::propsOf(self::APP_CONTEXT, $classes);

        foreach ($classes as $name => $class) {
            if ($class['isShared'] ?? false) {
                $shared = [
                    ...$shared,
                    ...self::propsOf($name, $classes),
                ];
            }
        }

        return $shared;
    }

    /**
     * Whether the class reads data for a page, so the classes it names matter.
     */
    private static function isResolver(string $name): bool
    {
        return str_ends_with($name, 'Resolver') || str_ends_with($name, 'Reader');
    }

    /**
     * Every class name a file writes.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function namesUsedBy(ParsedFile $file): array
    {
        $names = array_map(static fn (Name $name): string => $name->toString(), NodeIndex::findInstanceOf($file->statements, Name::class));

        return array_values(array_unique($names));
    }

    /**
     * The component a page object renders: its COMPONENT constant or what its component() returns as a literal.
     */
    private static function componentOf(Class_ $class): string|null
    {
        foreach (NodeIndex::findInstanceOf($class->stmts, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $const) {
                if ($const->name->toString() === 'COMPONENT' && $const->value instanceof String_) {
                    return $const->value->value;
                }
            }
        }

        $method = $class->getMethod('component');
        $first = $method instanceof ClassMethod ? ($method->stmts[0] ?? null) : null;

        if ($first instanceof Return_ && $first->expr instanceof String_) {
            return $first->expr->value;
        }

        return null;
    }

    /**
     * The props the class declares: each public property and promoted parameter that is sent.
     *
     * @param  ClassLike  $class
     * @return list<array{name: string, isLazy: bool, resolver: string|null}>
     */
    private static function propsDeclaredBy(ClassLike $class): array
    {
        $props = [];

        foreach ($class->getProperties() as $property) {
            if ($property->isPublic() && ! $property->isStatic()) {
                foreach ($property->props as $item) {
                    $props[] = self::propertyOf($item->name->toString(), $property->type, $property->attrGroups);
                }
            }
        }

        $constructor = $class->getMethod('__construct');

        foreach ($constructor instanceof ClassMethod ? $constructor->params : [] as $parameter) {
            if (self::isPromotedPublic($parameter) && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $props[] = self::propertyOf($parameter->var->name, $parameter->type, $parameter->attrGroups);
            }
        }

        return array_values(array_filter($props, static fn (array|null $propertyName = null): bool => $propertyName !== null));
    }

    /**
     * Whether a constructor parameter is a public property.
     */
    private static function isPromotedPublic(Param $parameter): bool
    {
        return $parameter->flags !== 0 && $parameter->isPublic();
    }

    /**
     * One prop, or none when it is hidden from the page.
     *
     * @param  string  $name
     * @param  Name|Identifier|UnionType|IntersectionType|ComplexType|null  $type
     * @param  array<AttributeGroup>  $groups
     * @return array{name: string, isLazy: bool, resolver: string|null}|null
     */
    private static function propertyOf(
        string $name,
        Name|Identifier|UnionType|IntersectionType|ComplexType|null $type,
        array $groups,
    ): array|null {
        $attributes = array_merge([], ...array_map(static fn ($group): array => $group->attrs, $groups));
        $attributeNames = array_map(static fn (Attribute $attribute): string => $attribute->name->getLast(), $attributes);

        if (in_array('Hidden', $attributeNames, true)) {
            return null;
        }

        return [
            'name' => $name,
            'isLazy' => self::isLazyType($type),
            'resolver' => self::resolverOf($attributes),
        ];
    }

    /**
     * Whether a type names one of the lazy prop types.
     */
    private static function isLazyType(Name|Identifier|ComplexType|null $type = null): bool
    {
        $types = $type instanceof UnionType || $type instanceof IntersectionType ? $type->types : [$type];

        return array_any($types, static fn ($one): bool => $one instanceof Name && in_array($one->toString(), self::LAZY_TYPES, true));
    }

    /**
     * The class a DataResolver or RecordReader attribute names.
     *
     * @param  array<Attribute>  $attributes
     * @return string|null
     */
    private static function resolverOf(array $attributes): string|null
    {
        foreach ($attributes as $attribute) {
            $first = $attribute->args[0]->value ?? null;
            $isReader = in_array($attribute->name->getLast(), ['DataResolver', 'RecordReader'], true);

            if ($isReader && $first instanceof ClassConstFetch && $first->class instanceof Name) {
                return $first->class->toString();
            }
        }

        return null;
    }

    /**
     * The facts of a frontend file: the selections it makes and the words it reads.
     *
     * @param  ParsedFile  $file
     * @param  string  $path
     * @return list<array<string, mixed>>
     */
    private static function frontendFacts(ParsedFile $file, string $path): array
    {
        if (! self::isFrontendSource($path)) {
            return [];
        }

        $scope = self::scopeOf($path);

        $selections = [
            ...self::reloadSelections($file->code),
            ...self::dataSelections($file->code),
            ...self::readSelections($file->code),
        ];

        $facts = [];
        $blanked = $file->code;

        foreach ($selections as $selection) {
            $blanked = substr_replace($blanked, str_repeat(' ', $selection['length']), $selection['offset'], $selection['length']);
            $line = substr_count($file->code, "\n", 0, $selection['offset']) + 1;

            $facts[] = [
                'kind' => 'selection',
                'path' => $path,
                'line' => $line,
                'scope' => $scope,
                'trigger' => $selection['trigger'],
                'keys' => $selection['keys'],
            ];
        }

        $facts[] = [
            'kind' => 'reads',
            'scope' => $scope,
            'words' => self::wordsOf($blanked),
        ];

        return $facts;
    }

    /**
     * Whether the frontend file is code a page runs.
     */
    private static function isFrontendSource(string $path): bool
    {
        $isTest = str_ends_with($path, '.test.ts') || str_ends_with($path, '.spec.ts') || str_ends_with($path, '.d.ts');

        return ! $isTest && array_intersect(explode('/', dirname($path)), self::SKIPPED_FOLDERS) === [];
    }

    /**
     * The pages a file belongs to: one page, the pages of one folder, or every page.
     */
    private static function scopeOf(string $path): string
    {
        if (self::regexMatch(self::PAGE_PATH, $path, $found) !== 1) {
            return self::ALL_PAGES;
        }

        $segments = explode('/', $found[1]);
        $isPartial = array_intersect($segments, ['partials', 'components']) !== [] || ! str_ends_with($path, '.vue');

        if (! $isPartial) {
            return '='.substr($found[1], 0, -strlen('.vue'));
        }

        $folder = [];

        foreach (array_slice($segments, 0, -1) as $segment) {
            if (in_array($segment, ['partials', 'components'], true)) {
                break;
            }

            $folder[] = $segment;
        }

        if ($folder === []) {
            return self::ALL_PAGES;
        }

        return '^'.implode('/', $folder).'/';
    }

    /**
     * The selections of reload, visit and link lists, such as only: ["a", "b"].
     *
     * @param  string  $code
     * @return list<array{trigger: string, keys: list<string>, offset: int, length: int}>
     */
    private static function reloadSelections(string $code): array
    {
        self::regexMatchAll(self::RELOAD_LIST, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_values(array_map(static fn (array $match): array => [
            'trigger' => $match[1][0],
            'keys' => self::literalsIn($match[2][0]),
            'offset' => $match[0][1],
            'length' => strlen($match[0][0]),
        ], $matches));
    }

    /**
     * The selections of Deferred, WhenVisible and InfiniteScroll data attributes.
     *
     * @param  string  $code
     * @return list<array{trigger: string, keys: list<string>, offset: int, length: int}>
     */
    private static function dataSelections(string $code): array
    {
        self::regexMatchAll(self::DATA_ATTRIBUTE, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_values(array_map(static fn (array $match): array => [
            'trigger' => 'data',
            'keys' => $match[1][0] === ':' ? self::literalsIn($match[2][0]) : array_map(trim(...), explode(',', $match[2][0])),
            'offset' => $match[0][1],
            'length' => strlen($match[0][0]),
        ], $matches));
    }

    /**
     * The selections of useProp calls.
     *
     * @param  string  $code
     * @return list<array{trigger: string, keys: list<string>, offset: int, length: int}>
     */
    private static function readSelections(string $code): array
    {
        self::regexMatchAll(self::PROPERTY_READER, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_values(array_map(static fn (array $match): array => [
            'trigger' => 'useProp',
            'keys' => [
                $match[1][0],
            ],
            'offset' => $match[0][1],
            'length' => strlen($match[0][0]),
        ], $matches));
    }

    /**
     * The plain string literals inside a piece of code.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function literalsIn(string $text): array
    {
        self::regexMatchAll(self::STRING_LITERAL, $text, $matches);

        return array_values(array_unique($matches[2]));
    }

    /**
     * Every word the code writes, a kebab-case word also as its camelCase prop name.
     *
     * @param  string  $code
     * @return list<string>
     */
    private static function wordsOf(string $code): array
    {
        self::regexMatchAll(self::WORD, $code, $matches);

        $words = [];

        foreach (array_unique($matches[0]) as $word) {
            $words[] = $word;

            if (str_contains($word, '-')) {
                $words[] = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $word))));
            }
        }

        return array_values(array_unique($words));
    }

    /**
     * The class facts by class name.
     *
     * @param  list<array<string, mixed>>  $all
     * @return array<string, array<string, mixed>>
     */
    private static function classesByName(array $all): array
    {
        $classes = [];

        foreach ($all as $fact) {
            if ($fact['kind'] === 'class') {
                $classes[$fact['name']] = $fact;
            }
        }

        return $classes;
    }

    /**
     * The classes that are page objects with a component, each with its name and component.
     *
     * @param  array<string, array<string, mixed>>  $classes
     * @return list<array{name: string, component: string}>
     */
    private static function targetsOf(array $classes): array
    {
        $targets = [];

        foreach ($classes as $name => $class) {
            $component = self::componentIn($name, $classes);

            if ($component !== null && self::isPageObject($name, $classes)) {
                $targets[] = [
                    'name' => $name,
                    'component' => $component,
                ];
            }
        }

        return $targets;
    }

    /**
     * The component the class or its nearest parent names.
     *
     * @param  string  $name
     * @param  array<string, array<string, mixed>>  $classes
     * @return string|null
     */
    private static function componentIn(string $name, array $classes): string|null
    {
        foreach (self::chainOf($name, $classes) as $class) {
            if ($class['component'] !== null) {
                return $class['component'];
            }
        }

        return null;
    }

    /**
     * Whether the class descends from the page object base.
     *
     * @param  string  $name
     * @param  array<string, array<string, mixed>>  $classes
     * @return bool
     */
    private static function isPageObject(string $name, array $classes): bool
    {
        $parents = array_map(static fn (array $class): string|null => $class['parent'], self::chainOf($name, $classes));

        return in_array(self::PAGE_OBJECT, $parents, true);
    }

    /**
     * The class and each parent we hold facts of, nearest first.
     *
     * @param  string  $name
     * @param  array<string, array<string, mixed>>  $classes
     * @return list<array<string, mixed>>
     */
    private static function chainOf(string $name, array $classes): array
    {
        $chain = [];

        while (isset($classes[$name]) && ! isset($chain[$name])) {
            $chain[$name] = $classes[$name];

            $name = $classes[$name]['parent'] ?? '';
        }

        return array_values($chain);
    }

    /**
     * The props of the class with those it inherits, by name.
     *
     * @param  string  $name
     * @param  array<string, array<string, mixed>>  $classes
     * @return array<string, array{isLazy: bool, resolver: string|null, owner: string}>
     */
    private static function propsOf(string $name, array $classes): array
    {
        $props = [];

        foreach (array_reverse(self::chainOf($name, $classes)) as $class) {
            $declared = $class['props'];

            foreach ($class['traits'] as $trait) {
                $traitProps = isset($classes[$trait]) ? $classes[$trait]['props'] : [];

                $declared = [
                    ...$traitProps,
                    ...$declared,
                ];
            }

            foreach ($declared as $propertyName) {
                $props[$propertyName['name']] = [
                    'isLazy' => $propertyName['isLazy'],
                    'resolver' => $propertyName['resolver'],
                    'owner' => $class['name'],
                ];
            }
        }

        return $props;
    }

    /**
     * Whether a file scope reaches the page of that component.
     */
    private static function covers(string $scope, string $component): bool
    {
        return match ($scope[0]) {
            '=' => substr($scope, 1) === $component,
            '^' => str_starts_with($component, substr($scope, 1)),
            default => true,
        };
    }

    /**
     * Whether two file scopes can reach one page.
     */
    private static function doesOverlap(string $first, string $second): bool
    {
        if ($first === self::ALL_PAGES || $second === self::ALL_PAGES) {
            return true;
        }

        $firstName = substr($first, 1);
        $secondName = substr($second, 1);

        return str_starts_with($firstName, $secondName) || str_starts_with($secondName, $firstName);
    }

    /**
     * The faults of one selection against the props its pages declare.
     *
     * @param  array<string, mixed>  $selection
     * @param  array<string, array{isLazy: bool, resolver: string|null, owner: string}>  $declared
     * @param  array<string, array<string, mixed>>  $classes
     * @param  list<array<string, mixed>>  $reads
     * @return list<string>
     */
    private function selectionFindings(array $selection, array $declared, array $classes, array $reads): array
    {
        $at = "{$selection['path']}:{$selection['line']}\t";
        $isOnly = $selection['trigger'] !== 'except' && $selection['trigger'] !== 'useProp';
        $found = [];

        foreach ($selection['keys'] as $key) {
            $root = explode('.', $key)[0];

            if (! isset($declared[$root])) {
                $found[] = "{$at}".self::UNKNOWN_KEY.": no page declares {$root}";

                continue;
            }

            if (! $isOnly) {
                continue;
            }

            if ($key !== $root && $declared[$root]['isLazy']) {
                $found[] = "{$at}".self::DOTTED_OBJECT.": {$key} builds {$root}";
            }

            $found = [
                ...$found,
                ...self::siblingFindings($at, $root, $declared, $classes),
            ];

            if ($this->isExcess($selection, $root, $reads)) {
                $found[] = "{$at}".self::EXCESS_SELECTION.": {$root}";
            }
        }

        return $found;
    }

    /**
     * Each sibling prop whose resolver the selected prop's resolver also uses.
     *
     * @param  string  $at
     * @param  string  $root
     * @param  array<string, array{isLazy: bool, resolver: string|null, owner: string}>  $declared
     * @param  array<string, array<string, mixed>>  $classes
     * @return list<string>
     */
    private static function siblingFindings(string $at, string $root, array $declared, array $classes): array
    {
        $resolver = $declared[$root]['resolver'];

        if ($resolver === null || ! isset($classes[$resolver])) {
            return [];
        }

        $used = self::usedWithCollaborators($resolver, $classes);
        $found = [];

        foreach ($declared as $name => $sibling) {
            if ($name !== $root && $sibling['resolver'] !== null && $sibling['resolver'] !== $resolver && in_array($sibling['resolver'], $used, true)) {
                $found[] = "{$at}".self::SIBLING_READ.": {$root} builds {$name}";
            }
        }

        return $found;
    }

    /**
     * The classes a resolver names, with those the resolvers it names name in turn.
     *
     * @param  string  $resolver
     * @param  array<string, array<string, mixed>>  $classes
     * @return list<string>
     */
    private static function usedWithCollaborators(string $resolver, array $classes): array
    {
        $direct = $classes[$resolver]['uses'];
        $nested = [];

        foreach ($direct as $name) {
            if (isset($classes[$name]) && self::isResolver($name)) {
                $nested = [
                    ...$nested,
                    ...$classes[$name]['uses'],
                ];
            }
        }

        return array_values(array_unique([...$direct, ...$nested]));
    }

    /**
     * Whether the selection loads the prop beside others and no file of its pages reads it.
     *
     * @param  array<string, mixed>  $selection
     * @param  string  $root
     * @param  list<array<string, mixed>>  $reads
     * @return bool
     */
    private function isExcess(array $selection, string $root, array $reads): bool
    {
        if (count($selection['keys']) < 2) {
            return false;
        }

        foreach ($reads as $read) {
            if (self::doesOverlap($selection['scope'], $read['scope']) && in_array($root, $read['words'], true)) {
                return false;
            }
        }

        return true;
    }

    // ----------[ Tests ]----------

    /**
     * Each fault is found at its selection, and a selection that reads what it loads is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/PageSelections';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $dotted = self::FIXTURES.'/DottedObject/resources/js/pages/lists';
                $unknown = self::FIXTURES.'/UnknownKey/resources/js/pages/mystery';
                $excess = self::FIXTURES.'/ExcessSelection/resources/js/pages/projects';
                $sibling = self::FIXTURES.'/SiblingRead/resources/js/pages/chat';

                return [
                    new FixtureCase(
                        'a dotted key into a prop built whole is found, a root of its own is not',
                        [
                            self::FIXTURES.'/DottedObject',
                        ],
                        [
                            "{$dotted}/LayoutItems.vue:7\tdotted selection builds its whole root: layout.items builds layout",
                        ],
                    ),
                    new FixtureCase(
                        'a selection of a prop no page sends is found, whatever form it takes',
                        [
                            self::FIXTURES.'/UnknownKey',
                        ],
                        [
                            "{$unknown}/Index.vue:16\tunknown key: no page declares mysteryDeferred",
                            "{$unknown}/Index.vue:19\tunknown key: no page declares mysteryVisible",
                            "{$unknown}/Index.vue:4\tunknown key: no page declares mysteryLive",
                            "{$unknown}/Index.vue:7\tunknown key: no page declares mysteryReload",
                        ],
                    ),
                    new FixtureCase(
                        'a prop loaded beside others that no file of its page reads is found',
                        [
                            self::FIXTURES.'/ExcessSelection',
                        ],
                        [
                            "{$excess}/Dialog.vue:7\tselection loads a prop no file of its pages reads: githubAccount",
                            "{$excess}/Dialog.vue:7\tselection loads a prop no file of its pages reads: latestImport",
                        ],
                    ),
                    new FixtureCase(
                        'a resolver that builds a sibling prop is found, one that builds nothing else is not',
                        [
                            self::FIXTURES.'/SiblingRead',
                        ],
                        [
                            "{$sibling}/Index.vue:5\tselected resolver also builds a sibling: unreadCount builds members",
                        ],
                    ),
                ];
            }
        };
    }
}
