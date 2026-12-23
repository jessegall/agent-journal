<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Http\Screens\Attributes\PageRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Override;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\EndpointSyntax;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Gives each endpoint its own scoped request under the base of its route family.
 */
final class EndpointRequestWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * @param  list<string>  $families  first path segments, or all families if the list is empty
     */
    public function __construct(private readonly array $families = []) {}

    #[Override]
    public static function fromArguments(array $arguments): static
    {
        foreach ($arguments as $family) {
            if ($family === '' || str_starts_with($family, '--') || str_contains(trim($family, '/'), '/')) {
                throw new InvalidArgumentException("Expected a route family, got {$family}.");
            }
        }

        return new self(array_map(static fn (string $family): string => trim($family, '/'), $arguments));
    }

    #[Override]
    protected function steps(): array
    {
        return [$this->writeRequests(...), UnusedImportDropper::class];
    }

    /**
     * Migrates one family at a time, keeping declared endpoint requests and existing validation.
     */
    private function writeRequests(CodebaseTree $tree): void
    {
        $sources = new EndpointSources($tree);
        $byFamily = [];
        $uses = [];

        foreach ($sources->endpoints($tree) as $endpoint) {
            $family = EndpointSyntax::family($endpoint->path);
            $byFamily[$family][] = $endpoint;

            foreach ($this->requestTakenBy($sources, $endpoint) as [, $request]) {
                $uses[$request] = ($uses[$request] ?? 0) + 1;
            }

            if ($endpoint->method === '') {
                foreach ($sources->pageRequest($endpoint->class) as $request) {
                    $uses[$request] = ($uses[$request] ?? 0) + 1;
                }
            }
        }

        foreach ($this->families ?: array_keys($byFamily) as $family) {
            $endpoints = $byFamily[$family] ?? throw new InvalidArgumentException("No endpoints for /{$family}.");
            $base = $this->familyBase($tree, $sources, $family, $endpoints);

            foreach ($endpoints as $endpoint) {
                $this->writeEndpoint($tree, $sources, $endpoint, $base, $uses);
            }
        }
    }

    /**
     * Finds the existing base by name or writes one in the owner of the family.
     *
     * @param  non-empty-list<EndpointSource>  $endpoints
     */
    private function familyBase(CodebaseTree $tree, EndpointSources $sources, string $family, array $endpoints): string
    {
        $short = EndpointSyntax::baseName($family);
        $matches = [];

        foreach ($sources->classes() as $name => [$file, $class]) {
            if (ClassNameText::shortName($name) === $short && $sources->extends($name, FormRequest::class)) {
                $matches[$name] = [$file, $class];
            }
        }

        if (count($matches) > 1) {
            throw new LogicException("Multiple bases named {$short} for /{$family}.");
        }

        foreach ($matches as $name => [$file, $class]) {
            $this->markScoped($file, $class);
            $this->makeExtendable($file, $class);

            return $name;
        }

        $homes = array_map($this->requestHome(...), $endpoints);
        [$namespace, $folder] = $homes[0];

        foreach ($homes as [$candidate, $directory]) {
            if ($candidate === 'App\\Http\\Requests') {
                [$namespace, $folder] = [$candidate, $directory];

                break;
            }
        }

        $this->addRequest($tree, $folder, $namespace, $short, FormRequest::class, false);

        return "{$namespace}\\{$short}";
    }

    /**
     * Wires the endpoint to its own request and gives that request the family base.
     *
     * @param  array<string, int>  $uses
     */
    private function writeEndpoint(
        CodebaseTree $tree,
        EndpointSources $sources,
        EndpointSource $endpoint,
        string $base,
        array $uses,
    ): void {
        [$namespace, $folder] = $this->requestHome($endpoint);
        $parameters = $this->requestTakenBy($sources, $endpoint);
        $existing = EndpointSyntax::attribute($endpoint->class, PageRequest::class)
            ->flatMap(static fn (Attribute $attribute) => EndpointSyntax::argument($attribute->args, 0, 'class'))
            ->flatMap(EndpointSyntax::className(...));
        $previous = $existing->getOrElse($parameters[0][1] ?? $this->pageParent($sources, $endpoint, $base));
        $short = $this->nameOf($endpoint, ClassNameText::shortName($base));
        $named = "{$namespace}\\{$short}";
        $keepsPrevious = $previous !== $base && ($uses[$previous] ?? 0) === 1
            && $sources->extends($previous, FormRequest::class);
        $own = $keepsPrevious ? $previous : $existing->getOrElse($named);

        if ($own === $base) {
            throw new LogicException("The generated name {$own} is the family base for {$endpoint->path}.");
        }

        $declaration = $sources->find($own);

        if ($declaration->isDefined()) {
            [$file, $class] = $declaration->get();
            $this->markScoped($file, $class);
            $this->giveBase($sources, $file, $class, $own, $base);
        } else {
            $parent = $sources->extends($previous, FormRequest::class) ? $previous : $base;

            foreach ($sources->find($parent) as [$file, $class]) {
                $this->makeExtendable($file, $class);
                $this->giveBase($sources, $file, $class, $parent, $base);
            }

            $this->addRequest($tree, $folder, $namespace, $short, $parent, true);
        }

        $this->bindEndpoint($endpoint, $own, $parameters);
    }

    /**
     * Keeps a page's compatible branch so its layout still gets the same request.
     */
    private function pageParent(EndpointSources $sources, EndpointSource $endpoint, string $base): string
    {
        if ($endpoint->method !== '') {
            return FormRequest::class;
        }

        return $sources->pageRequest($endpoint->class)
            ->filter(static fn (string $request): bool => $sources->extends($request, $base))
            ->getOrElse($base);
    }

    /**
     * Finds each request argument of a controller method, including a plain HTTP request.
     *
     * @return list<array{Param, string}>
     */
    private function requestTakenBy(EndpointSources $sources, EndpointSource $endpoint): array
    {
        $method = $endpoint->class->getMethod($endpoint->method);
        $requests = [];

        foreach ($method?->params ?? [] as $parameter) {
            if (! $parameter->type instanceof Name) {
                continue;
            }

            $name = CodebaseTree::resolvedNameOf($parameter->type);

            if ($name === Request::class || $sources->extends($name, FormRequest::class)) {
                $requests[] = [$parameter, $name];
            }
        }

        return $requests;
    }

    /**
     * Adds the request declaration to a page or gives the controller method the new type.
     *
     * @param  list<array{Param, string}>  $parameters
     */
    private function bindEndpoint(EndpointSource $endpoint, string $own, array $parameters): void
    {
        $file = $endpoint->file;
        $type = new Name(ClassNameText::shortName($own), ['resolvedName' => new FullyQualified($own)]);

        if ($endpoint->method === '') {
            if (EndpointSyntax::attribute($endpoint->class, PageRequest::class)->isDefined()) {
                return;
            }

            $attribute = new Attribute(new Name('PageRequest'), [new Arg(new ClassConstFetch($type, 'class'))]);
            $endpoint->class->attrGroups[] = new AttributeGroup([$attribute]);
            $file->import(PageRequest::class);
        } elseif (isset($parameters[0])) {
            [$parameter, $previous] = $parameters[0];

            if ($previous === $own) {
                return;
            }

            $parameter->type = $type;
        } else {
            $method = $endpoint->class->getMethod($endpoint->method)
                ?? throw new LogicException("{$endpoint->class->name} does not declare {$endpoint->method}.");
            array_unshift($method->params, new Param(new Variable('request'), type: $type));
        }

        $namespace = ClassNameText::namespaceOf($own);

        if ($file->namespaceName()->getOrElse('') !== $namespace) {
            $file->import($own);
        }

        $file->markChanged();
    }

    /**
     * Adds the family base at the first replaceable parent of the request.
     */
    private function giveBase(EndpointSources $sources, TreeFile $file, Class_ $class, string $own, string $base): void
    {
        if ($own === $base || $sources->extends($own, $base)) {
            return;
        }

        $parent = $class->extends instanceof Name ? CodebaseTree::resolvedNameOf($class->extends) : '';

        foreach ($sources->find($parent) as [$parentFile, $parentClass]) {
            if ($parentClass->isAbstract()) {
                break;
            }

            $this->giveBase($sources, $parentFile, $parentClass, $parent, $base);

            return;
        }

        $class->extends = new Name(ClassNameText::shortName($base), ['resolvedName' => new FullyQualified($base)]);
        $file->import($base);
        $file->markChanged();
    }

    /**
     * Lets an endpoint request extend a former leaf request.
     */
    private function makeExtendable(TreeFile $file, Class_ $class): void
    {
        if ($class->isFinal()) {
            $class->flags &= ~Modifiers::FINAL;
            $file->markChanged();
        }
    }

    /**
     * Marks a concrete request for one resolution per HTTP request.
     */
    private function markScoped(TreeFile $file, Class_ $class): void
    {
        if ($class->isAbstract() || EndpointSyntax::attribute($class, Scoped::class)->isDefined()) {
            return;
        }

        $class->attrGroups[] = new AttributeGroup([new Attribute(new Name('Scoped'))]);
        $file->import(Scoped::class);
        $file->markChanged();
    }

    /**
     * The request namespace and directory beside the endpoint's pages or controllers.
     *
     * @return array{string, string}
     */
    private function requestHome(EndpointSource $endpoint): array
    {
        $missing = new LogicException('Expected an endpoint namespace.');
        $namespace = $endpoint->file->namespaceName()->getOrThrow($missing);
        $names = explode('\\Http\\', $namespace, limit: 2);
        $paths = explode('/Http/', $endpoint->file->path, limit: 2);

        if (count($names) === 2 && count($paths) === 2) {
            return [$names[0].'\\Http\\Requests', $paths[0].'/Http/Requests'];
        }

        return [$namespace, dirname($endpoint->file->path)];
    }

    /**
     * The request name suggested by the route, or by its method when the route has no literal name.
     */
    private function nameOf(EndpointSource $endpoint, string $base): string
    {
        $class = (string) $endpoint->class->name;
        $entry = str_replace(['Controller', 'Responder'], '', $class);

        if ($endpoint->name === '') {
            $method = $endpoint->method === '__invoke' ? '' : ucfirst($endpoint->method);

            return $entry.$method.'Request';
        }

        $words = explode('.', $endpoint->name);
        $last = count($words) === 1 ? Str::singular($words[0]) : $words[array_key_last($words)];
        array_pop($words);
        $words = array_map(Str::singular(...), $words);
        $words[] = $last;
        $words = array_map(Str::studly(...), $words);
        $name = implode('', $words).'Request';

        if ($name !== $base) {
            return $name;
        }

        if (Str::singular($entry).'Request' !== $base) {
            return $entry.'Request';
        }

        $action = match ($endpoint->verb) {
            'post' => 'Store',
            'put', 'patch' => 'Update',
            'delete' => 'Delete',
            default => 'Show',
        };

        return Str::singular($entry).$action.'Request';
    }

    /**
     * Writes a scoped request declaration into the supplied tree.
     */
    private function addRequest(
        CodebaseTree $tree,
        string $folder,
        string $namespace,
        string $short,
        string $parent,
        bool $final,
    ): void {
        $imports = [Scoped::class];

        if (ClassNameText::namespaceOf($parent) !== $namespace) {
            $imports[] = $parent;
        }

        sort($imports);
        $uses = array_map(static fn (string $name): Use_ => new Use_([new UseItem(new Name($name))]), $imports);
        $declaration = new Class_($short, [
            'flags' => $final ? Modifiers::FINAL : 0,
            'extends' => new Name(ClassNameText::shortName($parent)),
            'attrGroups' => [new AttributeGroup([new Attribute(new Name('Scoped'))])],
        ]);
        $tree->addFile("{$folder}/{$short}.php", [
            new Declare_([new DeclareItem('strict_types', new Int_(1))]),
            new Namespace_(new Name($namespace), [...$uses, $declaration]),
        ]);
    }

    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            #[Override]
            public function fixtures(): array
            {
                $fixture = 'tests/Fixtures/RefactorTools/EndpointRequests';

                return [
                    new ToolFixtureCase(
                        'A page and controller get distinct requests for the same family.',
                        new EndpointRequestWriter(['shelves']),
                        [
                            "{$fixture}/ShelfIndexPage.php",
                            "{$fixture}/StoreShelfController.php",
                            "{$fixture}/ShelfRequest.php",
                            "{$fixture}/routes/web.php",
                        ],
                        createdPaths: ["{$fixture}/ShelfIndexRequest.php", "{$fixture}/ShelfStoreRequest.php"],
                    ),
                ];
            }
        };
    }
}
