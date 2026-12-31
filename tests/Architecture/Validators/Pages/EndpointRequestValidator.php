<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\RecordReader;
use App\Http\Layouts\Setups\ExtensionSetupStepPageLayout;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\CardObject;
use Generator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Spatie\LaravelData\Attributes\FromContainer;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EndpointSyntax;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Requires each HTTP endpoint to own a scoped request from its route family. A page takes that one or a request it
 * extends, so it shares one object with its layout, whose own request may be about another subject, such as the step of
 * a setup. A page of an extension's setup belongs to the family of setup steps, whatever its address.
 *
 * @phpstan-type ClassFact array{
 *   kind: 'class', name: string, parent: string, location: string, abstract: bool, scoped: bool,
 *   path: string, routed: bool, child: bool, childPath: string, parentPage: string, pageRequest: string,
 *   methods: array<string, list<string>>, taken: list<string>
 * }
 * @phpstan-type RouteFact array{
 *   kind: 'route', class: string, method: string, location: string, path: string, verb: string
 * }
 * @phpstan-type Endpoint array{
 *   location: string, label: string, path: string, requests: list<string>, taken: list<string>
 * }
 *
 * @extends CodeValidator<ClassFact|RouteFact>
 */
final readonly class EndpointRequestValidator extends CodeValidator
{
    /**
     * The attributes by which a property of a page takes a request, each with the parameter that names it.
     */
    private const array TAKING_ATTRIBUTES = [
        FromContainer::class => 'dependency',
        RecordReader::class => 'request',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...parent::paths(), base_path('routes/web.php'), ...self::domainFolders('routes')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/EndpointSyntax.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName instanceof Name) {
                $facts[] = self::classFact($file->path, $class);
            }
        }

        foreach (EndpointSyntax::controllers($file->statements) as $route) {
            $facts[] = [
                'kind' => 'route',
                'class' => $route['class'],
                'method' => $route['method'],
                'location' => "{$file->path}:{$route['line']}",
                'path' => $route['path'],
                'verb' => $route['verb'],
            ];
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $classes = [];
        $routes = [];

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                if ($fact['kind'] === 'class') {
                    $classes[$fact['name']] = $fact;
                } else {
                    $routes[] = $fact;
                }
            }
        }

        $forms = [FormRequest::class => true];
        $bases = [];

        foreach ($classes as $name => $class) {
            if (in_array(FormRequest::class, iterator_to_array(self::ancestors($name, $classes), false), true)) {
                $forms[$name] = true;

                $bases[ClassNameText::shortName($name)][] = $name;
            }
        }

        $used = [];
        $findings = [];

        foreach (self::endpoints($classes, $routes, $forms) as $endpoint) {
            ['location' => $location, 'label' => $label, 'path' => $path, 'requests' => $requests] = $endpoint;
            $where = "{$location}\t{$label}";

            if (count($requests) !== 1 || ! isset($forms[$requests[0]], $classes[$requests[0]])
                || $classes[$requests[0]]['abstract']) {
                $findings[] = "{$where} needs exactly one concrete form request of its own.";

                continue;
            }

            [$own] = $requests;
            $family = EndpointSyntax::family($path);
            $base = EndpointSyntax::baseName($family);
            $candidates = $bases[$base] ?? [];
            $ancestors = iterator_to_array(self::ancestors($own, $classes), false);

            if ($path === '' || count($candidates) !== 1 || ! in_array($candidates[0], $ancestors, true)) {
                $findings[] = "{$where} needs a request that extends {$base}.";
            }

            if (! $classes[$own]['scoped']) {
                $findings[] = "{$where} needs #[Scoped] on its request.";
            }

            if (isset($used[$own])) {
                $findings[] = "{$where} shares its request with {$used[$own]}.";
            }

            $used[$own] ??= $label;

            foreach (self::strangersAmong($endpoint['taken'], [$own, ...$ancestors], $forms) as $stranger) {
                $findings[] = "{$where} takes {$stranger} and not the request it names.";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give each page, card and controller endpoint its own #[Scoped] request beneath its route family base.';
    }

    /**
     * The inheritance, routing and request declarations supplied by one class.
     *
     * @param  string  $file
     * @param  Class_  $class
     * @return ClassFact
     */
    private static function classFact(string $file, Class_ $class): array
    {
        $route = EndpointSyntax::attribute($class, Route::class);
        $screen = EndpointSyntax::attribute($class, ChildScreen::class);
        $place = $screen->orElse(EndpointSyntax::attribute($class, ChildCard::class));
        $address = EndpointSyntax::attribute($class, ChildAddress::class);
        $childPath = self::textOf($address, 'path');
        $methods = [];

        foreach ($class->getMethods() as $method) {
            $parameters = [];

            foreach ($method->params as $parameter) {
                if ($parameter->type instanceof Name) {
                    $parameters[] = CodebaseTree::resolvedNameOf($parameter->type);
                }
            }

            $methods[$method->name->toLowerString()] = $parameters;
        }

        return [
            'kind' => 'class',
            'name' => $class->namespacedName?->toString() ?? '',
            'parent' => $class->extends instanceof Name ? CodebaseTree::resolvedNameOf($class->extends) : '',
            'location' => "{$file}:{$class->getStartLine()}",
            'abstract' => $class->isAbstract(),
            'scoped' => EndpointSyntax::attribute($class, Scoped::class)->isDefined(),
            'path' => self::textOf($route, 'path'),
            'routed' => $route->isDefined(),
            'child' => $place->isDefined() || EndpointSyntax::attribute($class, SharedTab::class)->isDefined(),
            'childPath' => $childPath === '' ? self::textOf($place, 'key') : $childPath,
            'parentPage' => self::namedClass($class, ParentPage::class, 'page'),
            'pageRequest' => self::namedClass($class, PageRequest::class, 'class'),
            'methods' => $methods,
            'taken' => self::takenBy($class),
        ];
    }

    /**
     * The classes the properties of a page take from the container or read their record with.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function takenBy(Class_ $class): array
    {
        $taken = [];

        foreach ($class->getProperties() as $property) {
            foreach (self::TAKING_ATTRIBUTES as $attribute => $parameter) {
                $taken = [...$taken, ...self::namedClassOf($property, $attribute, $parameter)];
            }
        }

        return array_values(array_unique($taken));
    }

    /**
     * The short names of the requests taken that the page's own request does not stand in for.
     *
     * @param  list<string>  $taken
     * @param  list<string>  $lineage  the page's own request and those it extends
     * @param  array<string, true>  $forms
     * @return list<string>
     */
    private static function strangersAmong(array $taken, array $lineage, array $forms): array
    {
        $requests = array_filter($taken, static fn (string $name): bool => isset($forms[$name]));

        return array_map(ClassNameText::shortName(...), array_values(array_diff($requests, $lineage)));
    }

    /**
     * The literal path or key declared by a route attribute.
     *
     * @param  Option<Attribute>  $attribute
     * @param  string  $parameter
     * @return string
     */
    private static function textOf(Option $attribute, string $parameter): string
    {
        return $attribute
            ->flatMap(static fn (Attribute $value) => EndpointSyntax::argument($value->args, 0, $parameter))
            ->map(static fn (Expr $value): string => $value instanceof String_ ? $value->value : '')
            ->getOrElse('');
    }

    /**
     * The class named by an attribute, or an empty string when it names none.
     */
    private static function namedClass(Class_ $class, string $attribute, string $parameter): string
    {
        return self::namedClassOf($class, $attribute, $parameter)->getOrElse('');
    }

    /**
     * The class named by an attribute on a class or a property; none when it names none.
     *
     * @param  Class_|Property  $holder
     * @param  string  $attribute
     * @param  string  $parameter
     * @return Option<string>
     */
    private static function namedClassOf(Class_|Property $holder, string $attribute, string $parameter): Option
    {
        return EndpointSyntax::attribute($holder, $attribute)
            ->flatMap(static fn (Attribute $value) => EndpointSyntax::argument($value->args, 0, $parameter))
            ->flatMap(EndpointSyntax::className(...));
    }

    /**
     * The parents of the declaration, nearest first.
     *
     * @param  string  $name
     * @param  array<string, ClassFact>  $classes
     * @return Generator<int, string>
     */
    private static function ancestors(string $name, array $classes): Generator
    {
        $seen = [$name => true];

        while (isset($classes[$name]) && $classes[$name]['parent'] !== '') {
            $name = $classes[$name]['parent'];

            if (isset($seen[$name])) {
                return;
            }

            $seen[$name] = true;

            yield $name;
        }
    }

    /**
     * The routes of pages and cards followed by controller endpoints.
     *
     * @param  array<string, ClassFact>  $classes
     * @param  list<RouteFact>  $routes
     * @param  array<string, true>  $forms
     * @return Generator<int, Endpoint>
     */
    private static function endpoints(array $classes, array $routes, array $forms): Generator
    {
        foreach ($classes as $name => $class) {
            if ($class['abstract'] || (! $class['routed'] && ! $class['child'])) {
                continue;
            }

            foreach (self::ancestors($name, $classes) as $parent) {
                $isSetupStep = $parent === ExtensionSetupStepPageLayout::class;

                if ($isSetupStep || $parent === PageObject::class || $parent === CardObject::class) {
                    yield [
                        'location' => $class['location'],
                        'label' => ClassNameText::shortName($name),
                        'path' => $isSetupStep ? '/setup' : self::pagePath($name, $classes),
                        'requests' => $class['pageRequest'] === '' ? [] : [$class['pageRequest']],
                        'taken' => $class['taken'],
                    ];

                    break;
                }
            }
        }

        foreach ($routes as $route) {
            $types = self::actionParameters($route, $classes);
            $requests = array_filter($types, static fn (string $type): bool => isset($forms[$type]));

            yield [
                'location' => $route['location'],
                'label' => strtoupper($route['verb']).' '.$route['path'],
                'path' => $route['path'],
                'requests' => array_values($requests),
                'taken' => [],
            ];
        }
    }

    /**
     * The address that supplies the page's first path segment.
     *
     * @param  string  $name
     * @param  array<string, ClassFact>  $classes
     * @param  array<string, true>  $seen
     * @return string
     */
    private static function pagePath(string $name, array $classes, array $seen = []): string
    {
        if (! isset($classes[$name]) || isset($seen[$name])) {
            return '';
        }

        if ($classes[$name]['routed']) {
            return $classes[$name]['path'];
        }

        $seen[$name] = true;

        foreach (self::ancestors($name, $classes) as $ancestor) {
            $page = $classes[$ancestor]['parentPage'] ?? '';

            if ($page !== '') {
                $parent = self::pagePath($page, $classes, $seen);

                if ($parent === '') {
                    return '';
                }

                return rtrim($parent, '/').'/'.$classes[$name]['childPath'];
            }
        }

        return '';
    }

    /**
     * The named parameter types of the method that answers the route.
     *
     * @param  RouteFact  $route
     * @param  array<string, ClassFact>  $classes
     * @return list<string>
     */
    private static function actionParameters(array $route, array $classes): array
    {
        $name = $route['class'];
        $method = strtolower($route['method']);
        $lineage = [$name, ...self::ancestors($name, $classes)];

        foreach ($lineage as $class) {
            if (isset($classes[$class]['methods'][$method])) {
                return $classes[$class]['methods'][$method];
            }
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            #[Override]
            public function fixtures(): array
            {
                $shelves = 'tests/Fixtures/EndpointRequestRule/Shelves.php';
                $setups = 'tests/Fixtures/EndpointRequestRule/SetupSteps.php';

                return [
                    new FixtureCase(
                        'each routed page and action needs its own scoped request beneath the family base',
                        [$shelves],
                        [
                            "{$shelves}:36\tMissingRequestPage needs exactly one concrete form request of its own.",
                            "{$shelves}:39\tWrongFamilyPage needs a request that extends ShelfRequest.",
                            "{$shelves}:43\tUnscopedPage needs #[Scoped] on its request.",
                            "{$shelves}:66\tShelfDetailsPage needs a request that extends ShelfRequest.",
                            "{$shelves}:66\tShelfDetailsPage shares its request with WrongFamilyPage.",
                            "{$shelves}:70\tBorrowingPage takes OtherRequest and not the request it names.",
                            "{$shelves}:52\tPOST /shelves shares its request with ShelfIndexPage.",
                            "{$shelves}:60\tPATCH /shelves/{shelf} needs exactly one concrete form request of its own.",
                        ],
                    ),
                    new FixtureCase(
                        'a setup step of an extension has an address of its own and a request of the setup steps',
                        [$setups],
                        ["{$setups}:29\tPrinterSetupPage needs a request that extends SetupStepRequest."],
                    ),
                ];
            }
        };
    }
}
