<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Bus\Contracts\CommandBus;
use Closure;
use Override;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Replaces a domain class's call of its own domain's store with the store method's one statement, the arguments in
 * place of its parameters and the caller's command bus in place of the store's; a store left unused goes or becomes
 * that bus. A call it cannot inline is left for a user. Takes no arguments.
 */
final class StoreCallInliner extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * An API: a class named <Something>Api right under its domain's namespace, the domain as its first group.
     */
    private const string STORE_NAME = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)\\\\[A-Z][A-Za-z]*Api$/';

    /**
     * The domain of a namespace, as its first group.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * The name the caller's command bus takes when the tool adds it.
     */
    private const string BUS_PROPERTY = 'commands';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->inlineStoreCalls(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Inlines every own-store call of every domain class.
     */
    private function inlineStoreCalls(CodebaseTree $tree): void
    {
        $stores = self::storesOf($tree);

        if ($stores === []) {
            return;
        }

        foreach ($tree->files(array_map(ClassNameText::shortName(...), array_keys($stores))) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class instanceof Class_) {
                    $this->inlineInClass($file, $class, $stores);
                }
            }
        }
    }

    /**
     * Every store class of the tree, by its full name.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, Class_>
     */
    private static function storesOf(CodebaseTree $tree): array
    {
        $stores = [];

        foreach ($tree->files(['Api']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class instanceof Class_ ? $class->namespacedName?->toString() ?? '' : '';

                if (preg_match(self::STORE_NAME, $name) === 1) {
                    $stores[$name] = $class;
                }
            }
        }

        return $stores;
    }

    /**
     * Inlines the class's calls of its own domain's store, and replaces or drops the store it no longer needs.
     *
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  array<string, Class_>  $stores
     */
    private function inlineInClass(TreeFile $file, Class_ $class, array $stores): void
    {
        $className = $class->namespacedName?->toString() ?? '';
        $domain = self::domainOf($className);
        $store = self::domainStoreOf($domain, $stores);

        if ($store === null || $className === $store) {
            return;
        }

        $storeClass = $stores[$store];
        $busProperty = self::busPropertyOf($class) ?? self::BUS_PROPERTY;
        $needsBus = false;

        foreach ($file->find(static fn (Node $node): bool => $node instanceof MethodCall) as $call) {
            if (! $call instanceof MethodCall || ! self::isInside($call, $class) || ! self::callsStore($call, $class, $store)) {
                continue;
            }

            $inlined = self::inlined($file, $call, $storeClass, $busProperty);

            if ($inlined === null) {
                continue;
            }

            $isWriteThroughParameter = $call->var instanceof Variable && self::usesBus($inlined, $busProperty);

            if ($isWriteThroughParameter) {
                continue;
            }

            $needsBus = $needsBus || self::usesBus($inlined, $busProperty);

            $file->replace($call, $inlined);
        }

        $this->settleStoreProperty($file, $class, $store, $needsBus, $busProperty);
    }

    /**
     * The expression that replaces the store call, none when the method is not one plain statement.
     */
    private static function inlined(TreeFile $file, MethodCall $call, Class_ $store, string $busProperty): Expr|null
    {
        $method = $call->name instanceof Identifier ? $store->getMethod($call->name->toString()) : null;
        $statement = $method?->stmts !== null && count($method->stmts) === 1 ? $method->stmts[0] : null;
        $body = $statement instanceof Return_ || $statement instanceof Expression ? $statement->expr : null;

        if ($method === null || ! $body instanceof Expr || ! self::isPlain($body, $store)) {
            return null;
        }

        $arguments = self::argumentsByParameter($method, $call);

        if ($arguments === null || ! self::isSafeToRepeat($body, $arguments)) {
            return null;
        }

        $cloned = new NodeTraverser(new CloningVisitor())->traverse([$body])[0];

        return self::rewritten($file, $cloned, $arguments, self::storeBusOf($store), $busProperty);
    }

    /**
     * The expression with each parameter replaced by its argument, the store's bus by the caller's, and each class
     * name written as the caller's file writes it.
     *
     * @param  TreeFile  $file
     * @param  Node  $body
     * @param  array<string, Expr>  $arguments
     * @param  string|null  $storeBus
     * @param  string  $busProperty
     * @return Expr
     */
    private static function rewritten(TreeFile $file, Node $body, array $arguments, string|null $storeBus, string $busProperty): Expr
    {
        $nameFor = static fn (string $class): Name => self::nameFor($file, $class);

        $visitor = new class($arguments, $storeBus, $busProperty, $nameFor) extends NodeVisitorAbstract
        {
            /**
             * @param  array<string, Expr>  $arguments
             * @param  string|null  $storeBus
             * @param  string  $busProperty
             * @param  Closure  $nameFor
             */
            public function __construct(
                private readonly array $arguments,
                private readonly string|null $storeBus,
                private readonly string $busProperty,
                private readonly Closure $nameFor,
            ) {}

            #[Override]
            public function enterNode(Node $node): Node|null
            {
                $resolved = $node->getAttribute('resolvedName');

                $node->setAttributes($resolved === null ? [] : ['resolvedName' => $resolved]);

                return null;
            }

            #[Override]
            public function leaveNode(Node $node): Node|null
            {
                if ($node instanceof Variable && is_string($node->name) && isset($this->arguments[$node->name])) {
                    return new NodeTraverser(new CloningVisitor())->traverse([$this->arguments[$node->name]])[0];
                }

                if ($this->isStoreBus($node)) {
                    return new PropertyFetch(new Variable('this'), $this->busProperty);
                }

                $resolved = $node instanceof Name ? $node->getAttribute('resolvedName') : null;

                if ($resolved instanceof FullyQualified) {
                    return ($this->nameFor)($resolved->toString());
                }

                return null;
            }

            /**
             * Whether it is store bus.
             */
            private function isStoreBus(Node $node): bool
            {
                return $node instanceof PropertyFetch && $node->name instanceof Identifier && $node->name->toString() === $this->storeBus;
            }
        };

        $rewritten = new NodeTraverser($visitor)->traverse([$body])[0];

        if ($rewritten instanceof Expr) {
            return $rewritten;
        }

        throw new \LogicException('An inlined body is an expression.');
    }

    /**
     * Each parameter's argument, from the call or the parameter's default; none when a parameter has neither or is
     * variadic, or an argument is unpacked.
     *
     * @param  ClassMethod  $method
     * @param  MethodCall  $call
     * @return array<string, Expr>|null
     */
    private static function argumentsByParameter(ClassMethod $method, MethodCall $call): array|null
    {
        $named = [];
        $positional = [];

        foreach ($call->args as $argument) {
            if (! $argument instanceof Arg || $argument->unpack) {
                return null;
            }

            if ($argument->name === null) {
                $positional[] = $argument->value;
            } else {
                $named[$argument->name->toString()] = $argument->value;
            }
        }

        $arguments = [];

        foreach ($method->params as $index => $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : null;
            $value = $named[$name ?? ''] ?? $positional[$index] ?? $parameter->default;

            if ($name === null || $parameter->variadic || $value === null) {
                return null;
            }

            $arguments[$name] = $value;
        }

        return $arguments;
    }

    /**
     * Whether every parameter used more than once has an argument that may be written twice: a variable, a
     * constant or a plain value.
     *
     * @param  Expr  $body
     * @param  array<string, Expr>  $arguments
     * @return bool
     */
    private static function isSafeToRepeat(Expr $body, array $arguments): bool
    {
        foreach ($arguments as $name => $argument) {
            $uses = new NodeFinder()->find($body, static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);
            $isSimple = $argument instanceof Variable || $argument instanceof ClassConstFetch || $argument instanceof Node\Scalar;

            if (count($uses) > 1 && ! $isSimple) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the body names neither self, static nor parent, and uses $this only for the store's command bus.
     */
    private static function isPlain(Expr $body, Class_ $store): bool
    {
        $bus = self::storeBusOf($store);
        $finder = new NodeFinder();

        $selfNames = $finder->find($body, static fn (Node $node): bool => $node instanceof Name && in_array(strtolower($node->toString()), [
            'self',
            'static',
            'parent',
        ], true));

        $currentUses = $finder->find($body, static fn (Node $node): bool => $node instanceof Variable && $node->name === 'this');
        $busUses = $finder->find($body, static fn (Node $node): bool => $node instanceof PropertyFetch && $node->var instanceof Variable && $node->var->name === 'this' && $node->name instanceof Identifier && $node->name->toString() === $bus);

        return $selfNames === [] && count($currentUses) === count($busUses);
    }

    /**
     * The name of the store's command bus property, none when it has none.
     */
    private static function storeBusOf(Class_ $store): string|null
    {
        return self::busPropertyOf($store);
    }

    /**
     * The name of the class's command bus property or promoted parameter, none when it has none.
     */
    private static function busPropertyOf(Class_ $class): string|null
    {
        foreach (self::typedMembersOf($class) as $name => $type) {
            if ($type === CommandBus::class) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Each property and promoted constructor parameter of the class, by name, with the full name of its type.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    private static function typedMembersOf(Class_ $class): array
    {
        $members = [];

        foreach ($class->getProperties() as $property) {
            $type = $property->type instanceof Name ? self::fullNameOf($property->type) : '';

            foreach ($property->props as $item) {
                $members[$item->name->toString()] = $type;
            }
        }

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            $isPromoted = $parameter->flags !== 0;
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

            if ($isPromoted && $parameter->type instanceof Name) {
                $members[$name] = self::fullNameOf($parameter->type);
            }
        }

        return $members;
    }

    /**
     * Whether the call is made on the domain's store: a property typed as it, a parameter of the enclosing method
     * typed as it, or $this->makeApi(Store::class).
     */
    private static function callsStore(MethodCall $call, Class_ $class, string $store): bool
    {
        $target = $call->var;

        if ($target instanceof PropertyFetch && $target->var instanceof Variable && $target->var->name === 'this' && $target->name instanceof Identifier) {
            return (self::typedMembersOf($class)[$target->name->toString()] ?? '') === $store;
        }

        if ($target instanceof MethodCall && $target->name instanceof Identifier && $target->name->toString() === 'makeApi') {
            $argument = $target->args[0] ?? null;
            $value = $argument instanceof Arg ? $argument->value : null;

            return $value instanceof ClassConstFetch && $value->class instanceof Name && self::fullNameOf($value->class) === $store;
        }

        return $target instanceof Variable && self::parameterTypeOf($call, $target) === $store;
    }

    /**
     * The full type name of the enclosing method's parameter the variable names, empty when it names none.
     */
    private static function parameterTypeOf(Node $node, Variable $variable): string
    {
        $method = $node->getAttribute('parent');

        while ($method !== null && ! $method instanceof ClassMethod) {
            $method = $method->getAttribute('parent');
        }

        foreach ($method?->params ?? [] as $parameter) {
            if ($parameter->var instanceof Variable && $parameter->var->name === $variable->name && $parameter->type instanceof Name) {
                return self::fullNameOf($parameter->type);
            }
        }

        return '';
    }

    /**
     * Removes the store property or parameter the class no longer uses, or turns it into the command bus the
     * inlined writes need; adds a command bus parameter when the store is still used and none is there.
     */
    private function settleStoreProperty(TreeFile $file, Class_ $class, string $store, bool $needsBus, string $busProperty): void
    {
        $hasBus = self::busPropertyOf($class) !== null;

        foreach (self::typedMembersOf($class) as $name => $type) {
            if ($type !== $store) {
                continue;
            }

            $isUsed = $file->find(static fn (Node $node): bool => $node instanceof PropertyFetch && $node->name instanceof Identifier && $node->name->toString() === $name && self::isInside($node, $class)) !== [];

            if ($isUsed) {
                continue;
            }

            if ($needsBus && ! $hasBus) {
                self::turnIntoBus($file, $class, $name, $store, $busProperty);

                $hasBus = true;
            } else {
                self::removeMember($class, $name);
            }

            $file->markChanged();
        }

        if ($needsBus && ! $hasBus) {
            self::addBusParameter($file, $class, $busProperty);
        }
    }

    /**
     * Makes the store's property or parameter the command bus, under the bus's name.
     */
    private static function turnIntoBus(TreeFile $file, Class_ $class, string $name, string $store, string $busProperty): void
    {
        $file->import(CommandBus::class);

        $busType = new Name('CommandBus');

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === $name) {
                    $property->type = $busType;

                    $item->name = new Node\VarLikeIdentifier($busProperty);

                    self::pointContainerAt($property->attrGroups, $store);
                }
            }
        }

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            if ($parameter->var instanceof Variable && $parameter->var->name === $name) {
                $parameter->type = $busType;
                $parameter->var = new Variable($busProperty);

                self::pointContainerAt($parameter->attrGroups, $store);
            }
        }
    }

    /**
     * Points a FromContainer attribute that names the store at the command bus.
     *
     * @param  list<Node\AttributeGroup>  $groups
     * @param  string  $store
     */
    private static function pointContainerAt(array $groups, string $store): void
    {
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                self::pointArgumentAtBus($attribute, $store);
            }
        }
    }

    /**
     * Replaces the attribute's Store::class argument with CommandBus::class.
     */
    private static function pointArgumentAtBus(Attribute $attribute, string $store): void
    {
        foreach ($attribute->args as $argument) {
            $value = $argument->value;

            if ($value instanceof ClassConstFetch && $value->class instanceof Name && self::fullNameOf($value->class) === $store) {
                $argument->value = new ClassConstFetch(new Name('CommandBus'), 'class');
            }
        }
    }

    /**
     * Removes the property or promoted parameter of the name, and the constructor when that leaves it empty.
     */
    private static function removeMember(Class_ $class, string $name): void
    {
        $class->stmts = array_values(array_filter($class->stmts, static fn (Node $statement): bool => ! $statement instanceof Property || $statement->props[0]->name->toString() !== $name));

        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return;
        }

        $constructor->params = array_values(array_filter($constructor->params, static fn (Param $parameter): bool => ! $parameter->var instanceof Variable || $parameter->var->name !== $name));

        $isEmpty = $constructor->params === [] && $constructor->stmts === [];

        if ($isEmpty) {
            $class->stmts = array_values(array_filter($class->stmts, static fn (Node $statement): bool => $statement !== $constructor));
        }
    }

    /**
     * Adds a private promoted command bus parameter to the constructor.
     */
    private static function addBusParameter(TreeFile $file, Class_ $class, string $busProperty): void
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return;
        }

        $file->import(CommandBus::class);

        $constructor->params[] = new Param(new Variable($busProperty), null, new Name('CommandBus'), flags: Modifiers::PRIVATE);

        $file->markChanged();
    }

    /**
     * Whether the expression uses the caller's command bus.
     */
    private static function usesBus(Expr $expression, string $busProperty): bool
    {
        return new NodeFinder()->findFirst($expression, static fn (Node $node): bool => $node instanceof PropertyFetch && $node->name instanceof Identifier && $node->name->toString() === $busProperty) !== null;
    }

    /**
     * Whether the node stands inside the class.
     */
    private static function isInside(Node $node, Class_ $class): bool
    {
        $parent = $node->getAttribute('parent');

        while ($parent !== null && $parent !== $class) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent === $class;
    }

    /**
     * The full name of the domain's store, none when the domain has none.
     *
     * @param  string  $domain
     * @param  array<string, Class_>  $stores
     * @return string|null
     */
    private static function domainStoreOf(string $domain, array $stores): string|null
    {
        foreach (array_keys($stores) as $store) {
            if ($domain !== '' && preg_match(self::STORE_NAME, $store, $matches) === 1 && $matches[1] === $domain && self::domainOf($store) === $domain) {
                return $store;
            }
        }

        return null;
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    private static function domainOf(string $name): string
    {
        if (preg_match(self::DOMAIN_NAMESPACE, $name, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * The name the file writes for the class: short when the file imports it, is in its namespace, or can import it.
     */
    private static function nameFor(TreeFile $file, string $class): Name
    {
        $short = ClassNameText::shortName($class);
        $namespace = $file->namespaceNode()?->name?->toString() ?? '';
        $imported = $file->imports()[strtolower($short)] ?? null;
        $name = new Name($short);

        if ($namespace !== ClassNameText::namespaceOf($class) && $imported === null) {
            $file->import($class);
        }

        if ($imported !== null && $imported !== $class) {
            $name = new FullyQualified($class);
        }

        $name->setAttribute('resolvedName', new FullyQualified($class));

        return $name;
    }

    // ----------[ Tests ]----------

    /**
     * A domain's own store calls are inlined, and the store gives way to the command bus where a write was inlined.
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
                        'A domain reads its models and dispatches its commands itself.',
                        new StoreCallInliner(),
                        [
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Shelves/ShelvesApi.php',
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Shelves/ShelfController.php',
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Shelves/ShelfRequest.php',
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Shelves/ShelvesPageLayout.php',
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Shelves/ShelfLabeler.php',
                            'tests/Fixtures/RefactorTools/InlineStoreCalls/Domain/Readers/ReaderPage.php',
                        ],
                    ),
                ];
            }
        };
    }
}
