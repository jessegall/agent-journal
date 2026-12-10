<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\HasCreatedScopes;
use App\Deprecated\Models\Support\Concerns\HasUpdatedScopes;
use App\Deprecated\Support\Resolver\ClassScopeDeclaration;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use App\Deprecated\Support\Resolver\Scopes\ClosureScope;
use App\Deprecated\Support\Resolver\Scopes\IdScope;
use App\Deprecated\Support\Resolver\Scopes\LoadScope;
use App\Deprecated\Support\Resolver\Scopes\PageScope;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;
use App\Support\Resolver\Scopes\IdListScope;
use Illuminate\Database\Eloquent\Attributes\Scope as ScopeAttribute;
use Illuminate\Database\Eloquent\Model;
use PhpParser\BuilderFactory;
use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Throwable;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SkipsFailures;
use Tools\Refactoring\PHP\Support\TreeFile;
use UnitEnum;

/**
 * Moves what a class's #[Scoped] and #[EntryPath] attributes say into the reads themselves (doc 279): every scope a resolver
 * parameter carries, its own, its class's, a base class's or an interface's, becomes a narrowing called on it before
 * each read, with the value the scope took from what the method is handed: #[EntryPath] on $session becomes
 * $this->session->byId($command->sessionId)->resolve(). The model scopes it calls are marked #[ResolverNarrowing].
 * A class it cannot move whole is left as it is and printed on stderr with why; a base class or interface loses its
 * #[Scoped] only when no class under it was left.
 */
final class ScopedToNarrowings extends RefactorTool implements SkipsFailures
{
    /**
     * The model scopes a moved read calls, as [model class, scope name].
     *
     * @var array<string, array{string, string}>
     */
    private array $calledScopes = [];

    /**
     * The classes left as they were, by name.
     *
     * @var array<string, true>
     */
    private array $leftClasses = [];

    private BuilderFactory $factory;

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->factory = new BuilderFactory();
    }

    protected function steps(): array
    {
        return [
            $this->moveScopesIntoReads(...),
            $this->dropInheritedScopes(...),
            $this->findNarrowingCalls(...),
            $this->markCalledScopes(...),
            DropUnusedImports::class,
        ];
    }

    private function moveScopesIntoReads(CodebaseTree $tree): void
    {
        // The tree keeps a file a step changed while it hands the files out, so each is moved as it comes.
        $this->eachFile($tree->files('Resolver'), $this->moveMovableFile(...));
    }

    private function moveMovableFile(TreeFile $file): void
    {
        if (self::isMovable($file)) {
            $this->moveFile($file);
        }
    }

    private static function isMovable(TreeFile $file): bool
    {
        $isTool = str_contains($file->path, '/tools/');
        $isMachinery = str_contains($file->path, '/app/Support/Resolver/') || str_contains($file->path, '/Resolvers/Scopes/');

        return ! $isTool && ! $isMachinery;
    }

    private function moveFile(TreeFile $file): void
    {
        foreach ($file->nodesOf(Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name === '' || $class->isAbstract() || ! class_exists($name)) {
                continue;
            }

            try {
                $this->moveClass($file, $class, $name);
            } catch (Throwable $left) {
                $this->leftClasses[$name] = true;
                fwrite(STDERR, "{$name} left: {$left->getMessage()}\n");
            }
        }
    }

    /**
     * Moves every scope of every resolver parameter of the class into its reads, or none when one cannot be moved.
     */
    private function moveClass(TreeFile $file, Stmt\Class_ $class, string $name): void
    {
        $reflector = Reflector::of($name);
        $declaration = ClassScopeDeclaration::of($reflector);
        $built = self::builtInputOf($class);
        $changes = [];

        foreach ($this->resolverParametersOf($class) as [$method, $parameter]) {
            $reflected = self::reflectedParameterOf($reflector, $method->name->toString(), $parameter);
            $resolver = self::resolverClassOf($parameter);

            if ($reflected === null || $resolver === null) {
                continue;
            }

            $calls = $this->narrowingsOf($declaration->scopesFor($reflected, $resolver), $resolver);
            $reads = $this->readsOf($class, $method, $parameter, $built);

            if ($calls === [] && ! self::hasScopeAttributes($parameter)) {
                continue;
            }

            if ($calls !== [] && $reads === []) {
                throw new RuntimeException('$'.self::nameOf($parameter).' carries scopes but is never read');
            }

            $changes[] = [
                $parameter,
                $calls,
                $reads,
            ];
        }

        $hasClassScopes = self::hasClassScopes($class);

        if ($changes === [] && ! $hasClassScopes) {
            return;
        }

        // Every read is narrowed before any is replaced, so a class that cannot move is left untouched.
        $replacements = [];

        foreach ($changes as [, $calls, $reads]) {
            foreach ($reads as [$read, $input]) {
                $replacements[] = [
                    $read,
                    $this->narrowed($read, $calls, $input),
                ];
            }
        }

        foreach ($replacements as [$read, $narrowed]) {
            $file->replace($read, $narrowed);
        }

        if ($built !== null && self::readsBuiltInput($replacements)) {
            self::takeBuiltInput($file, $class, $built);
        }

        foreach (self::methodsHandedInput($replacements) as $method) {
            self::handInput($class, $method);
        }

        foreach ($changes as [$parameter]) {
            self::dropScopeAttributes($parameter);
        }

        self::dropClassScopes($class, $file->code);
        $file->markChanged();
    }

    /**
     * Each resolver parameter of the class: those of its constructor, and those of its other methods after the first.
     *
     * @return list<array{Stmt\ClassMethod, Node\Param}>
     */
    private function resolverParametersOf(Stmt\Class_ $class): array
    {
        $found = [];

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                if (self::resolverClassOf($parameter) !== null) {
                    $found[] = [
                        $method,
                        $parameter,
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * The model resolver class the parameter is typed as, if it is one.
     *
     * @return class-string<ModelResolver<mixed, Model>>|null
     */
    private static function resolverClassOf(Node\Param $parameter): string|null
    {
        $type = $parameter->type instanceof Node\Name ? CodebaseTree::resolvedNameOf($parameter->type) : '';

        if ($type !== '' && class_exists($type) && is_subclass_of($type, ModelResolver::class)) {
            return $type;
        }

        return null;
    }

    private static function reflectedParameterOf(Reflector $class, string $method, Node\Param $parameter): ReflectedParameter|null
    {
        foreach ($class->method($method)->parameters() as $reflected) {
            if ($reflected->name() === self::nameOf($parameter)) {
                return $reflected;
            }
        }

        return null;
    }

    /**
     * The narrowing calls the scopes become, in order, as [name, value paths or values].
     *
     * @param  list<Scope|class-string<Scope>>  $scopes
     * @return list<array{string, list<mixed>}>
     */
    private function narrowingsOf(array $scopes, string $resolver): array
    {
        $model = $resolver::modelClass();

        $narrowed = array_filter($scopes, self::isNarrowing(...));

        return array_values(array_map(fn (Scope|string $scope): array => $this->narrowingOf($scope, $model), $narrowed));
    }

    /**
     * Whether the scope narrows which records are read: #[Load] and the page of #[Paged] stay on the parameter.
     */
    private static function isNarrowing(Scope|string $scope): bool
    {
        return ! $scope instanceof LoadScope && ! $scope instanceof PageScope;
    }

    /**
     * The narrowing one scope becomes; a scope that reads who is signed in or any other entry cannot be moved.
     *
     * @return array{string, list<mixed>}
     */
    private function narrowingOf(Scope|string $scope, string $model): array
    {
        $isValueFree = is_string($scope) && ! property_exists($scope, 'source') && new $scope()->predicate() !== '';

        if ($isValueFree) {
            $predicate = new $scope()->predicate();
            $this->calledScopes["{$model}::{$predicate}"] = [
                $model,
                $predicate,
            ];

            return [
                $predicate,
                [],
            ];
        }

        if (is_string($scope)) {
            throw new RuntimeException(class_basename($scope).' takes no value from the method');
        }

        if ($scope instanceof IdScope || $scope instanceof IdListScope) {
            return [
                $scope instanceof IdScope ? 'byId' : 'byIds',
                [self::pathOf($scope->source)],
            ];
        }

        if ($scope instanceof ClosureScope) {
            return $this->closureNarrowingOf($scope, $model);
        }

        $source = property_exists($scope, 'source') ? new ReflectionProperty($scope, 'source')->getValue($scope) : null;

        if (! $source instanceof EntryPath || $scope->predicate() === '') {
            throw new RuntimeException(class_basename($scope).' reads no value by a path');
        }

        $this->calledScopes["{$model}::{$scope->predicate()}"] = [
            $model,
            $scope->predicate(),
        ];

        return [
            $scope->predicate(),
            [self::pathOf($source)],
        ];
    }

    /**
     * The narrowing a scope by name becomes: the model scope its generated closure calls, with its values.
     *
     * @return array{string, list<mixed>}
     */
    private function closureNarrowingOf(ClosureScope $scope, string $model): array
    {
        $narrowing = new ReflectionProperty($scope, 'narrowing')->getValue($scope);
        $values = new ReflectionProperty($scope, 'values')->getValue($scope);
        $function = new ReflectionFunction($narrowing);
        $lines = file((string) $function->getFileName()) ?: [];
        $line = $lines[$function->getStartLine() - 1] ?? '';

        if (preg_match('/\$query->(\w+)\(/', $line, $match) !== 1) {
            throw new RuntimeException('a closure scope that calls no model scope');
        }

        $this->calledScopes["{$model}::{$match[1]}"] = [
            $model,
            $match[1],
        ];

        return [
            $match[1],
            array_map(self::valueOf(...), $values),
        ];
    }

    private static function valueOf(mixed $value): mixed
    {
        return match (true) {
            $value instanceof EntryPath => self::pathOf($value),
            $value instanceof FixedValue => $value->value,
            default => $value,
        };
    }

    /**
     * The path a bind reads, as a list of property names; a bind of another entry than the method's input cannot move.
     *
     * @return array{path: list<string>}
     */
    private static function pathOf(mixed $source): array
    {
        if (! $source instanceof EntryPath || $source->path === '' || $source->entry === 'authentication') {
            throw new RuntimeException('a scope reads a value outside what the method is handed');
        }

        return [
            'path' => explode('.', $source->path),
            'entry' => $source->entry,
        ];
    }

    /**
     * Each read of the parameter, $this->name for a constructor parameter or $name for a method's own, with the
     * variable of what the method that reads it is handed.
     *
     * @param  array{string, string, Expr\StaticCall, Expr}|null  $built
     * @return list<array{Expr, Expr|null}>
     */
    private function readsOf(Stmt\Class_ $class, Stmt\ClassMethod $declaring, Node\Param $parameter, array|null $built): array
    {
        $name = self::nameOf($parameter);
        $isProperty = $declaring->name->toString() === '__construct';
        $methods = $isProperty ? $class->getMethods() : [$declaring];
        $reads = [];

        foreach ($methods as $method) {
            $found = TreeFile::findIn($method->stmts ?? [], static fn (Node $node): bool => $isProperty
                ? $node instanceof Expr\PropertyFetch && $node->var instanceof Expr\Variable && $node->var->name === 'this'
                    && $node->name instanceof Node\Identifier && $node->name->toString() === $name
                : $node instanceof Expr\Variable && $node->name === $name);

            foreach ($found as $read) {
                $input = self::inputOf($method, $name) ?? self::builtInputFetch($built) ?? self::handedInputOf($class, $method);
                $input?->setAttribute('parameters', array_map(self::nameOf(...), $method->params));
                $reads[] = [
                    $read,
                    $input ?? self::parametersOnly($method),
                ];
            }
        }

        return $reads;
    }

    /**
     * What a resolver built by its own static maker is handed: the one context entry the maker builds, such as
     * ResolverContext::of(['page' => $selection]) after $selection = new AgentSelection($agentId), as [entry name,
     * its class, the ResolverFactory::build call, the variable]; none when the class has no such maker.
     *
     * @return array{string, string, Expr\StaticCall, Expr}|null
     */
    private static function builtInputOf(Stmt\Class_ $class): array|null
    {
        foreach ($class->getMethods() as $method) {
            $contexts = TreeFile::findIn($method->stmts ?? [], self::isContextOfOneEntry(...));
            $builds = TreeFile::findIn($method->stmts ?? [], self::isFactoryBuild(...));
            $context = $contexts[0] ?? null;

            if (! $context instanceof Expr\StaticCall || ! ($builds[0] ?? null) instanceof Expr\StaticCall) {
                continue;
            }

            $item = $context->getArgs()[0]->value->items[0];
            $variable = $item->value;
            $isNew = $variable instanceof Expr\New_ && $variable->class instanceof Node\Name;
            $type = $isNew ? CodebaseTree::resolvedNameOf($variable->class) : self::constructedTypeOf($method, $variable->name);

            if ($type !== '') {
                return [
                    $item->key->value,
                    $type,
                    $builds[0],
                    $variable,
                ];
            }
        }

        return null;
    }

    private static function isContextOfOneEntry(Node $node): bool
    {
        $array = $node instanceof Expr\StaticCall && $node->class instanceof Node\Name && $node->name instanceof Node\Identifier
            && CodebaseTree::resolvedNameOf($node->class) === ResolverContext::class && $node->name->toString() === 'of'
            ? ($node->getArgs()[0]->value ?? null) : null;
        $item = $array instanceof Expr\Array_ && count($array->items) === 1 ? $array->items[0] : null;

        $isVariable = $item?->value instanceof Expr\Variable && is_string($item->value->name);
        $isNew = $item?->value instanceof Expr\New_;

        return $item?->key instanceof Node\Scalar\String_ && ($isVariable || $isNew);
    }

    private static function isFactoryBuild(Node $node): bool
    {
        return $node instanceof Expr\StaticCall && $node->class instanceof Node\Name && $node->name instanceof Node\Identifier
            && CodebaseTree::resolvedNameOf($node->class) === ResolverFactory::class && $node->name->toString() === 'build'
            && count($node->args) === 2;
    }

    /**
     * The class the method assigns to the variable with new, or takes it as a parameter of; empty when neither.
     */
    private static function constructedTypeOf(Stmt\ClassMethod $method, string $variable): string
    {
        foreach (TreeFile::findIn($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Expr\Assign) as $assign) {
            $isVariable = $assign->var instanceof Expr\Variable && $assign->var->name === $variable;

            if ($isVariable && $assign->expr instanceof Expr\New_ && $assign->expr->class instanceof Node\Name) {
                return CodebaseTree::resolvedNameOf($assign->expr->class);
            }
        }

        foreach ($method->params as $parameter) {
            if (self::nameOf($parameter) === $variable && $parameter->type instanceof Node\Name) {
                return CodebaseTree::resolvedNameOf($parameter->type);
            }
        }

        return '';
    }

    /**
     * $this-><entry>, the property the built input is kept in, read with its class; none without a built input.
     *
     * @param  array{string, string, Expr\StaticCall, Expr}|null  $built
     */
    private static function builtInputFetch(array|null $built): Expr|null
    {
        if ($built === null) {
            return null;
        }

        return new Expr\PropertyFetch(new Expr\Variable('this'), $built[0], [
            'holderClass' => $built[1],
            'isBuiltInput' => true,
            'entry' => $built[0],
        ]);
    }

    /**
     * What handle() is handed, for a private method only handle() calls: the method then takes it as a parameter of its
     * own. None for any other method.
     */
    private static function handedInputOf(Stmt\Class_ $class, Stmt\ClassMethod $method): Expr\Variable|null
    {
        $handle = $class->getMethod('handle');
        $first = $handle?->params[0] ?? null;
        $isOnlyCalledByHandle = $handle !== null && $method->isPrivate() && self::callsOf($class, $method) !== []
            && count(self::callsOf($class, $method)) === count(self::callsOf($handle, $method));

        $isPassedOn = array_any(self::callsOf($class, $method), static fn (Expr\MethodCall $call): bool => $call->isFirstClassCallable());

        if ($first === null || ! $first->type instanceof Node\Name || ! $isOnlyCalledByHandle || $isPassedOn) {
            return null;
        }

        $type = CodebaseTree::resolvedNameOf($first->type);

        return new Expr\Variable(self::nameOf($first), [
            'holderClass' => $type,
            'handedTo' => $method->name->toString(),
        ]);
    }

    /**
     * Each $this->method(...) call under the node.
     *
     * @return list<Expr\MethodCall>
     */
    private static function callsOf(Node $node, Stmt\ClassMethod $method): array
    {
        $name = $method->name->toString();

        return TreeFile::findIn($node, static fn (Node $call): bool => $call instanceof Expr\MethodCall
            && $call->var instanceof Expr\Variable && $call->var->name === 'this'
            && $call->name instanceof Node\Identifier && $call->name->toString() === $name);
    }

    /**
     * The names of the private methods a narrowed read hands handle()'s input to.
     *
     * @param  list<array{Expr, Expr}>  $replacements
     * @return list<string>
     */
    private static function methodsHandedInput(array $replacements): array
    {
        $methods = [];

        foreach ($replacements as [, $narrowed]) {
            foreach (TreeFile::findIn($narrowed, static fn (Node $node): bool => $node->getAttribute('handedTo') !== null) as $input) {
                $methods[$input->getAttribute('handedTo')] = true;
            }
        }

        return array_keys($methods);
    }

    /**
     * Gives the private method handle()'s input as its last parameter, and passes it at each call in handle().
     */
    private static function handInput(Stmt\Class_ $class, string $name): void
    {
        $handle = $class->getMethod('handle');
        $method = $class->getMethod($name);
        $input = $handle?->params[0] ?? null;

        if ($handle === null || $method === null || $input === null) {
            return;
        }

        $inputName = self::nameOf($input);
        $method->params[] = new Node\Param(new Expr\Variable($inputName), null, clone $input->type);

        foreach (self::callsOf($handle, $method) as $call) {
            $call->args[] = new Node\Arg(new Expr\Variable($inputName));
        }
    }

    /**
     * Whether a narrowed read takes a value from the built input.
     *
     * @param  list<array{Expr, Expr}>  $replacements
     */
    private static function readsBuiltInput(array $replacements): bool
    {
        foreach ($replacements as [, $narrowed]) {
            $fetches = TreeFile::findIn($narrowed, static fn (Node $node): bool => $node->getAttribute('isBuiltInput') === true);

            if ($fetches !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keeps the built input in a constructor property of its entry's name, and hands it from the maker:
     * ResolverFactory::build(self::class, $context, ['page' => $selection]).
     *
     * @param  array{string, string, Expr\StaticCall, Expr}  $built
     */
    private static function takeBuiltInput(TreeFile $file, Stmt\Class_ $class, array $built): void
    {
        [$entry, $type, $build, $variable] = $built;
        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            throw new RuntimeException('a built input needs a constructor to keep it');
        }

        $flags = Modifiers::PRIVATE | Modifiers::READONLY;
        $constructor->params[] = new Node\Param(new Expr\Variable($entry), null, new Node\Name(class_basename($type)), flags: $flags);
        $inputs = new Expr\Array_([new Node\ArrayItem(clone $variable, new Node\Scalar\String_($entry))]);
        $build->args[] = new Node\Arg($inputs);
        $file->import($type);
    }

    /**
     * The variable of what the method is handed: its first parameter, which is not the resolver itself; none for a
     * method handed nothing, which can still take narrowings that read no value.
     */
    private static function inputOf(Stmt\ClassMethod $method, string $resolver): Expr\Variable|null
    {
        $first = $method->params[0] ?? null;
        $name = $first === null ? '' : self::nameOf($first);
        $type = $first?->type instanceof Node\Name ? CodebaseTree::resolvedNameOf($first->type) : '';

        // A first parameter that holds no object, such as an id, is not what the method is handed.
        $isObject = $type !== '' && (class_exists($type) || interface_exists($type));

        // Only a public method is handed its input by the bus or the engine; a private one's object is a value of its own.
        if ($name === '' || $name === $resolver || ! $isObject || ! $method->isPublic()) {
            return null;
        }

        return new Expr\Variable($name, ['holderClass' => $type]);
    }

    /**
     * A stand-in input for a method handed nothing, carrying only the names of its parameters.
     */
    private static function parametersOnly(Stmt\ClassMethod $method): Expr\Variable
    {
        $names = array_map(self::nameOf(...), $method->params);

        return new Expr\Variable('', ['parameters' => $names, 'isParametersOnly' => true]);
    }

    /**
     * The read with each narrowing called on it, in order.
     *
     * @param  list<array{string, list<mixed>}>  $calls
     */
    private function narrowed(Expr $read, array $calls, Expr|null $input): Expr
    {
        $narrowed = clone $read;

        foreach ($calls as [$name, $values]) {
            $arguments = array_map(fn (mixed $value): Node\Arg => new Node\Arg($this->expressionOf($value, $input)), $values);
            $narrowed = new Expr\MethodCall($narrowed, $name, $arguments);
        }

        return $narrowed;
    }

    private function expressionOf(mixed $value, Expr|null $input): Expr
    {
        // A value of another entry, such as the window's from, is the reading method's own parameter of that name.
        $isOtherEntry = is_array($value) && ($value['entry'] ?? '') !== '';
        $parameter = $isOtherEntry ? end($value['path']) : '';

        // A value of the entry a resolver's own maker builds is read from where the resolver keeps it.
        if ($isOtherEntry && $input?->getAttribute('entry') === $value['entry']) {
            return self::fetchOf($input, $value['path']);
        }

        if ($isOtherEntry && in_array($parameter, $input?->getAttribute('parameters', []) ?? [], true)) {
            return new Expr\Variable($parameter);
        }

        if ($isOtherEntry) {
            throw new RuntimeException('a scope reads a value of another entry the method is not handed by name');
        }

        if ($input?->getAttribute('isParametersOnly') === true) {
            $input = null;
        }

        if (is_array($value) && isset($value['path']) && $input === null) {
            throw new RuntimeException('a read takes a value from what its method is handed, and the method is handed nothing');
        }

        if (is_array($value) && isset($value['path'])) {
            return self::fetchOf($input, $value['path']);
        }

        if ($value instanceof UnitEnum) {
            return new Expr\ClassConstFetch(new Node\Name\FullyQualified($value::class), $value->name);
        }

        if (is_object($value)) {
            throw new RuntimeException('a scope takes an object it was given as it is');
        }

        return $this->factory->val($value);
    }

    /**
     * The value along the path, read the way the resolver read it: a word the holder has a method of is called
     * ($command->actor()), any other is its property.
     *
     * @param  list<string>  $path
     */
    private static function fetchOf(Expr $input, array $path): Expr
    {
        $fetched = clone $input;
        $holder = $input->getAttribute('holderClass', '');

        foreach ($path as $word) {
            $isGetter = $holder !== '' && method_exists($holder, $word);
            $fetched = $isGetter ? new Expr\MethodCall($fetched, $word) : new Expr\PropertyFetch($fetched, $word);
            $holder = self::nextHolderOf($holder, $word, $isGetter);
        }

        return $fetched;
    }

    /**
     * The class of the value a word of the path reads, as declared; empty when it is no class.
     */
    private static function nextHolderOf(string $holder, string $word, bool $isGetter): string
    {
        $hasProperty = $holder !== '' && property_exists($holder, $word);
        $type = match (true) {
            $isGetter => new ReflectionMethod($holder, $word)->getReturnType(),
            $hasProperty => new ReflectionProperty($holder, $word)->getType(),
            default => null,
        };

        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            return $type->getName();
        }

        return '';
    }

    private static function hasScopeAttributes(Node\Param $parameter): bool
    {
        return self::attributesIn($parameter->attrGroups, [EntryPath::class, Scoped::class]) !== [];
    }

    private static function hasClassScopes(Stmt\ClassLike $class): bool
    {
        return self::attributesIn($class->attrGroups, [Scoped::class]) !== [];
    }

    private static function dropScopeAttributes(Node\Param $parameter): void
    {
        $parameter->attrGroups = self::withoutAttributes($parameter->attrGroups, [EntryPath::class, Scoped::class]);
    }

    /**
     * Drops the class's #[Scoped] with the divider above them, keeping its other comments and its doc comment.
     */
    private static function dropClassScopes(Stmt\ClassLike $class, string $code): void
    {
        if (! self::hasClassScopes($class)) {
            return;
        }

        $documentation = self::headerDocumentationOf($class, $code);
        $class->attrGroups = self::withoutAttributes($class->attrGroups, [Scoped::class]);
        $kept = array_values(array_filter($class->getComments(), self::isKeptComment(...)));
        $class->setAttribute('comments', $kept);

        // With other attributes left, the header keeps its own text and the doc comment in it.
        if ($documentation !== '' && $class->attrGroups === []) {
            $class->setDocComment(new Doc($documentation));
        }
    }

    /**
     * The doc comment written between the class's attributes and its keyword, which the parser gives no node.
     */
    private static function headerDocumentationOf(Stmt\ClassLike $class, string $code): string
    {
        $start = $class->getStartFilePos();
        $name = $class->name?->getStartFilePos() ?? $start;
        $header = substr($code, $start, max(0, $name - $start));

        if (preg_match('~/\*\*.*?\*/~s', $header, $match) === 1) {
            return $match[0];
        }

        return '';
    }

    private static function isKeptComment(Comment $comment): bool
    {
        return ! str_contains($comment->getText(), '----------[ Scopes ]----------');
    }

    /**
     * The attributes of the groups of the given classes.
     *
     * @param  list<Node\AttributeGroup>  $groups
     * @param  list<string>  $classes
     * @return list<Node\Attribute>
     */
    private static function attributesIn(array $groups, array $classes): array
    {
        $found = [];

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array(CodebaseTree::resolvedNameOf($attribute->name), $classes, true)) {
                    $found[] = $attribute;
                }
            }
        }

        return $found;
    }

    /**
     * The groups without the attributes of the given classes; a group left empty goes.
     *
     * @param  list<Node\AttributeGroup>  $groups
     * @param  list<string>  $classes
     * @return list<Node\AttributeGroup>
     */
    private static function withoutAttributes(array $groups, array $classes): array
    {
        $kept = [];

        foreach ($groups as $group) {
            $attributes = array_values(array_filter(
                $group->attrs,
                static fn (Node\Attribute $attribute): bool => ! in_array(CodebaseTree::resolvedNameOf($attribute->name), $classes, true),
            ));

            if ($attributes !== []) {
                $group->attrs = $attributes;
                $kept[] = $group;
            }
        }

        return $kept;
    }

    /**
     * Drops #[Scoped] from each base class and interface none of whose classes was left.
     */
    private function dropInheritedScopes(CodebaseTree $tree): void
    {
        foreach ($tree->files('Scoped') as $file) {
            foreach ($file->nodesOf(Stmt\ClassLike::class) as $declaration) {
                $name = $declaration->namespacedName?->toString() ?? '';
                $isBase = $declaration instanceof Stmt\Interface_ || $declaration instanceof Stmt\Class_ && $declaration->isAbstract();

                if ($isBase && self::hasClassScopes($declaration) && ! $this->hasLeftClassUnder($name)) {
                    self::dropClassScopes($declaration, $file->code);
                    $file->markChanged();
                }
            }
        }
    }

    private function hasLeftClassUnder(string $base): bool
    {
        foreach (array_keys($this->leftClasses) as $left) {
            if (is_subclass_of($left, $base)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Finds the model scopes read as narrowings anywhere: a call in a chain that starts on a resolver property, a
     * resolver parameter or a resolver's static read, named as a scope of that resolver's model.
     */
    private function findNarrowingCalls(CodebaseTree $tree): void
    {
        $resolvers = self::modelResolversIn($tree);

        foreach ($tree->files('Resolver') as $file) {
            // Traits read too, such as a handler's shared reading concern.
            foreach ($file->nodesOf(Stmt\ClassLike::class) as $class) {
                $this->findCallsIn($class, $resolvers);
            }
        }
    }

    /**
     * @param  list<string>  $resolvers
     */
    private function findCallsIn(Stmt\ClassLike $class, array $resolvers): void
    {
        $typed = [];

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                $type = $parameter->type instanceof Node\Name ? CodebaseTree::resolvedNameOf($parameter->type) : '';
                $typed[self::nameOf($parameter)] = in_array($type, $resolvers, true) ? $type : ($typed[self::nameOf($parameter)] ?? '');
            }
        }

        foreach (TreeFile::findIn($class, static fn (Node $node): bool => $node instanceof Expr\MethodCall) as $call) {
            $resolver = self::rootResolverOf($call, $typed, $resolvers);
            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

            if ($resolver !== '' && in_array($name, self::scopeNamesOf($resolver::modelClass()), true)) {
                $model = $resolver::modelClass();
                $this->calledScopes["{$model}::{$name}"] = [
                    $model,
                    $name,
                ];
            }
        }
    }

    /**
     * The resolver class the chain the call is part of starts on, empty when it starts on no resolver.
     *
     * @param  array<string, string>  $typed  the class's resolver properties and parameters by name
     * @param  list<string>  $resolvers
     */
    private static function rootResolverOf(Expr\MethodCall $call, array $typed, array $resolvers): string
    {
        $root = $call->var;

        while ($root instanceof Expr\MethodCall) {
            $root = $root->var;
        }

        $isProperty = $root instanceof Expr\PropertyFetch && $root->var instanceof Expr\Variable && $root->var->name === 'this'
            && $root->name instanceof Node\Identifier;
        $isVariable = $root instanceof Expr\Variable && is_string($root->name);
        $isStatic = $root instanceof Expr\StaticCall && $root->class instanceof Node\Name;

        return match (true) {
            $isProperty => $typed[$root->name->toString()] ?? '',
            $isVariable => $typed[$root->name] ?? '',
            $isStatic && in_array(CodebaseTree::resolvedNameOf($root->class), $resolvers, true) => CodebaseTree::resolvedNameOf($root->class),
            default => '',
        };
    }

    /**
     * The concrete model resolvers of the codebase.
     *
     * @return list<class-string<ModelResolver<mixed, Model>>>
     */
    private static function modelResolversIn(CodebaseTree $tree): array
    {
        $resolvers = [];

        foreach ($tree->files('extends ModelResolver') as $file) {
            foreach ($file->nodesOf(Stmt\Class_::class) as $class) {
                $name = $class->namespacedName?->toString() ?? '';

                if (! $class->isAbstract() && class_exists($name) && is_subclass_of($name, ModelResolver::class)) {
                    $resolvers[] = $name;
                }
            }
        }

        return $resolvers;
    }

    /**
     * The names of the model's #[Scope] methods, its traits' and parents' included.
     *
     * @return list<string>
     */
    private static function scopeNamesOf(string $model): array
    {
        $names = [];

        foreach (new ReflectionClass($model)->getMethods() as $method) {
            if ($method->getAttributes(ScopeAttribute::class) !== []) {
                $names[] = $method->getName();
            }
        }

        return $names;
    }

    /**
     * Marks each model scope a moved read calls #[ResolverNarrowing], in the class or trait that declares it; the time
     * scopes every resolver has need no mark.
     */
    private function markCalledScopes(CodebaseTree $tree): void
    {
        $marked = [];

        foreach ($this->calledScopes as [$model, $scope]) {
            $owners = [
                $model,
                ...array_values(class_uses_recursive($model)),
                ...array_values(class_parents($model)),
            ];

            foreach ($owners as $owner) {
                $method = $tree->methodOf($owner, $scope);
                $file = $tree->declaringFileOf($owner);
                $isTimeScope = in_array($owner, [HasCreatedScopes::class, HasUpdatedScopes::class], true);

                // A scope of a trait or parent many models share is marked once.
                $isMarked = $file !== null && isset($marked["{$file->path}::{$scope}"]);

                if ($method !== null && $file !== null && ! $isTimeScope && ! $isMarked) {
                    $marked["{$file->path}::{$scope}"] = true;
                    $this->mark($file, $method);

                    break;
                }
            }
        }
    }

    private function mark(TreeFile $file, Stmt\ClassMethod $method): void
    {
        $isMarked = self::attributesIn($method->attrGroups, [ResolverNarrowing::class]) !== [];

        foreach ($method->attrGroups as $group) {
            $isScopeGroup = self::attributesIn([$group], [ScopeAttribute::class]) !== [];

            if ($isScopeGroup && ! $isMarked) {
                $group->attrs[] = new Node\Attribute(new Node\Name(class_basename(ResolverNarrowing::class)));
                $file->import(ResolverNarrowing::class);
                $file->markChanged();

                return;
            }
        }
    }

    private static function nameOf(Node\Param $parameter): string
    {
        if ($parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [];
            }
        };
    }
}
