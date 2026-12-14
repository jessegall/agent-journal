<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ForeignMessageValidator finds: a command of another domain built by hand becomes the call of a method of
 * that domain's API that builds it, which the tool adds to the API from the command's constructor, and the API is given
 * to the caller's constructor. A static method that builds one stops being static. Takes no arguments.
 */
final class ApiCommandWriter extends RefactorTool
{
    /**
     * The domain a class belongs to: its namespace up to the domain as the first group and its name as the second.
     */
    private const string DOMAIN_NAMESPACE = '/^(.*?\\\\?Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*))(?:\\\\|$)/';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->routeForeignCommands(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Replaces each command of another domain a domain class builds with the call of that domain's API.
     */
    private function routeForeignCommands(CodebaseTree $tree): void
    {
        foreach ($tree->files(['Command(']) as $file) {
            if (preg_match('#/domain/(?:Core/)?\w+/tests/#', $file->path) === 1) {
                continue;
            }

            foreach ($file->nodesOf(Class_::class) as $class) {
                $this->routeIn($tree, $file, $class);
            }
        }
    }

    /**
     * Routes the foreign commands one class builds.
     */
    private function routeIn(CodebaseTree $tree, TreeFile $file, Class_ $class): void
    {
        $caller = self::domainOf($class->namespacedName?->toString() ?? '');

        if ($caller === null) {
            return;
        }

        foreach (NodeIndex::findInstanceOf($class, New_::class) as $new) {
            $command = $new->class instanceof Name ? DomainDependencyReader::fullNameOf($new->class) : '';
            $owner = self::domainOf($command);

            if ($owner === null || $owner[1] === $caller[1] || ! str_ends_with($command, 'Command')) {
                continue;
            }

            $api = "{$owner[0]}\\{$owner[1]}Api";

            if ($tree->classDeclaration($api) === null || $tree->classDeclaration($command) === null) {
                continue;
            }

            $method = lcfirst(substr($command, (int) strrpos($command, '\\') + 1));

            $this->addBuilder($tree, $api, $command, $method);

            $property = self::giveDependency($file, $class, $api, lcfirst($owner[1]));
            $call = new MethodCall(new PropertyFetch(new Variable('this'), $property), $method, $new->args);

            self::makeInstanceMethod($class, $new);

            $file->replace($new, $call);
        }
    }

    /**
     * Adds to the API the method that builds the command from its constructor's values, when it has none yet.
     */
    private function addBuilder(CodebaseTree $tree, string $api, string $command, string $method): void
    {
        $apiFile = $tree->declaringFileOf($api);
        $apiClass = $tree->classDeclaration($api);
        $constructor = self::constructorOf($tree, $command);

        if ($apiFile === null || ! $apiClass instanceof Class_ || $apiClass->getMethod($method) !== null) {
            return;
        }

        $short = substr($command, (int) strrpos($command, '\\') + 1);
        $parameters = array_map(fn (Param $parameter): Param => $this->copyOf($apiFile, $parameter), $constructor?->params ?? []);
        $arguments = array_map(static fn (Param $parameter): Arg => new Arg($parameter->var), $parameters);

        $builder = new ClassMethod($method, [
            'flags' => Modifiers::PUBLIC,
            'params' => $parameters,
            'returnType' => new Name($short),
            'stmts' => [
                new Return_(new New_(new Name($short), $arguments)),
            ],
        ]);

        $builder->setDocComment(new Doc(self::commentOf($constructor, $short)));

        $apiClass->stmts[] = $builder;

        $apiFile->import($command);

        $apiFile->markChanged();
    }

    /**
     * The constructor of the command or of the nearest parent class that declares one, or null when none does.
     */
    private static function constructorOf(CodebaseTree $tree, string $class): ClassMethod|null
    {
        $declaration = $tree->classDeclaration($class);

        while ($declaration instanceof Class_) {
            $constructor = $declaration->getMethod('__construct');

            if ($constructor !== null || $declaration->extends === null) {
                return $constructor;
            }

            $declaration = $tree->classDeclaration(DomainDependencyReader::fullNameOf($declaration->extends));
        }

        return null;
    }

    /**
     * The builder's doc comment: what it gives back, with the @param lines of the command's constructor.
     */
    private static function commentOf(ClassMethod|null $constructor, string $short): string
    {
        $text = $constructor?->getDocComment()?->getText() ?? '';
        $tags = preg_match_all('/^\s*\*\s*@param\b[^\n]*/m', $text, $found) > 0 ? $found[0] : [];
        $lines = array_map(static fn (string $line): string => '     * '.ltrim(ltrim($line), '* '), $tags);

        $lines[] = "     * @return {$short}";

        return "/**\n     * The {$short} for a caller to yield in its own batch.\n     *\n".implode("\n", $lines)."\n     */";
    }

    /**
     * A constructor value as a new plain parameter, its class types imported into the API's file.
     */
    private function copyOf(TreeFile $apiFile, Param $parameter): Param
    {
        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : 'value';

        $default = $parameter->default === null ? null : self::freshDefault($parameter->default);

        return new Param(new Variable($name), $default, $this->typeIn($apiFile, $parameter->type), $parameter->byRef, $parameter->variadic);
    }

    /**
     * A new node for a constructor value's default: an empty list or a constant such as null, true or false.
     */
    private static function freshDefault(Node $default): Node|null
    {
        if ($default instanceof Array_ && $default->items === []) {
            return new Array_([], ['kind' => Array_::KIND_SHORT]);
        }

        if ($default instanceof ConstFetch) {
            return new ConstFetch(new Name($default->name->toString()));
        }

        return null;
    }

    /**
     * The type written for the API's file: each class name imported and written short.
     */
    private function typeIn(TreeFile $apiFile, Node|null $type): Node|null
    {
        if ($type instanceof Name) {
            $full = DomainDependencyReader::fullNameOf($type);

            $apiFile->import($full);

            return new Name(substr($full, (int) strrpos($full, '\\') + 1));
        }

        if ($type instanceof NullableType) {
            return new NullableType($this->typeIn($apiFile, $type->type));
        }

        if ($type instanceof UnionType) {
            return new UnionType(array_map(fn (Node $member): Node => $this->typeIn($apiFile, $member), $type->types));
        }

        if ($type instanceof Identifier) {
            return new Identifier($type->toString());
        }

        return null;
    }

    /**
     * The property of the caller that holds the API: the one its constructor already takes, or a new one.
     */
    private static function giveDependency(TreeFile $file, Class_ $class, string $api, string $name): string
    {
        $constructor = $class->getMethod('__construct');

        $short = substr($api, (int) strrpos($api, '\\') + 1);

        foreach ($constructor?->params ?? [] as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type : null;
            $isApi = $type !== null && (DomainDependencyReader::fullNameOf($type) === $api || $type->toString() === $short);

            if ($isApi && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                return $parameter->var->name;
            }
        }

        $flags = $class->isReadonly() ? Modifiers::PRIVATE : Modifiers::PRIVATE | Modifiers::READONLY;
        $parameter = new Param(new Variable($name), null, new Name($short), flags: $flags);

        if ($constructor === null) {
            $constructor = new ClassMethod('__construct', [
                'flags' => Modifiers::PUBLIC,
                'params' => [],
                'stmts' => [],
            ]);

            array_unshift($class->stmts, $constructor);
        }

        $constructor->params[] = $parameter;

        $file->import($api);

        $file->markChanged();

        return $name;
    }

    /**
     * Makes the static method that holds the node an instance method, and its calls through self:: calls on $this.
     */
    private static function makeInstanceMethod(Class_ $class, Node $node): void
    {
        foreach ($class->getMethods() as $method) {
            $holds = NodeIndex::findFirst($method->stmts ?? [], static fn (Node $found): bool => $found === $node) !== null;

            if (! $holds || ! $method->isStatic()) {
                continue;
            }

            $method->flags &= ~Modifiers::STATIC;

            foreach (NodeIndex::findInstanceOf($class, StaticCall::class) as $call) {
                $callsIt = $call->class instanceof Name && in_array($call->class->toString(), ['self', 'static'], true)
                    && $call->name instanceof Identifier && $call->name->toString() === $method->name->toString();

                if ($callsIt) {
                    self::replaceInClass($class, $call, new MethodCall(new Variable('this'), $method->name->toString(), $call->args));
                }
            }

            self::makeCallersInstanceMethods($class, $method);
        }
    }

    /**
     * Makes each static method that calls the method through $this an instance method too.
     */
    private static function makeCallersInstanceMethods(Class_ $class, ClassMethod $called): void
    {
        foreach ($class->getMethods() as $method) {
            $calls = NodeIndex::findFirst($method->stmts ?? [], static fn (Node $node): bool => $node instanceof MethodCall
                && $node->var instanceof Variable && $node->var->name === 'this'
                && $node->name instanceof Identifier && $node->name->toString() === $called->name->toString()) !== null;

            if ($calls && $method->isStatic()) {
                $method->flags &= ~Modifiers::STATIC;

                self::makeCallersInstanceMethods($class, $method);
            }
        }
    }

    /**
     * Puts the new node where the old one stands, anywhere inside the class.
     */
    private static function replaceInClass(Node $parent, Node $old, Node $new): void
    {
        foreach ($parent->getSubNodeNames() as $name) {
            $value = $parent->{$name};

            if ($value === $old) {
                $parent->{$name} = $new;

                return;
            }

            if ($value instanceof Node) {
                self::replaceInClass($value, $old, $new);
            }

            if (is_array($value)) {
                foreach ($value as $key => $item) {
                    if ($item === $old) {
                        $parent->{$name}[$key] = $new;

                        return;
                    }

                    if ($item instanceof Node) {
                        self::replaceInClass($item, $old, $new);
                    }
                }
            }
        }
    }

    /**
     * The domain of a full class name, as its namespace and its name, or null outside every domain.
     *
     * @param  string  $className
     * @return array{0: string, 1: string}|null
     */
    private static function domainOf(string $className): array|null
    {
        if (preg_match(self::DOMAIN_NAMESPACE, $className, $matches) === 1) {
            return [
                $matches[1],
                $matches[2],
            ];
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Another domain's command built by hand becomes the call of that domain's API, which gets the builder.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'Another domain\'s command becomes its API\'s builder, given to the caller\'s constructor.',
                        new ApiCommandWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ApiCommands/Domain/Lamps/LampsApi.php',
                            'tests/Fixtures/RefactorTools/ApiCommands/Domain/Lamps/Commands/LightLampCommand.php',
                            'tests/Fixtures/RefactorTools/ApiCommands/Domain/Shades/DrawShadeHandler.php',
                        ],
                    ),
                ];
            }
        };
    }
}
