<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a file's classes say about resolvers, for the resolver shape rules to judge: each typed value, each call on
 * one, each option read that throws at once, each static and scope call, each resolver scope constant above a class and each method. Which class is a model
 * resolver is decided where the rules are judged.
 *
 * @phpstan-type TypedValue array{fact: 'typed', class: string, line: int, method: string, name: string, place: string, types: list<string>, resolvesAs: string, documentedType: string, attributes: list<string>}
 * @phpstan-type CallOnValue array{fact: 'call', class: string, line: int, method: string, name: string, called: string, arguments: int, isLowercased: bool}
 * @phpstan-type StaticCallOn array{fact: 'static', class: string, line: int, target: string, called: string, isLowercased: bool}
 * @phpstan-type ThrownRead array{fact: 'thrown', class: string, line: int, method: string, name: string}
 * @phpstan-type ScopeCall array{fact: 'scope', class: string, line: int, called: string}
 * @phpstan-type NamedClassScope array{fact: 'namedClassScope', class: string, line: int, scope: string, path: string, models: list<string>}
 * @phpstan-type DeclaredMethod array{fact: 'method', class: string, line: int, name: string, isPublic: bool, isStatic: bool, parameters: list<array{name: string, types: list<string>}>, returns: list<string>}
 *
 * @extends ArchitectureValidator<TypedValue|CallOnValue|ThrownRead|StaticCallOn|ScopeCall|NamedClassScope|DeclaredMethod>
 */
final readonly class ResolverShapeScan extends ArchitectureValidator
{
    private const array SCOPE_CALLS = ['withScope', 'withoutScope'];

    private const array LOWERCASING = ['strtolower', 'mb_strtolower'];

    private const array READS = ['resolve', 'exists'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-shapes-11';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...$this->factsOf($class));
        }

        return $facts;
    }

    /**
     * @return list<TypedValue|CallOnValue|ThrownRead|StaticCallOn|ScopeCall|NamedClassScope|DeclaredMethod>
     */
    private function factsOf(Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $facts = [];

        foreach (self::namedScopesOf($class) as $entry) {
            $facts[] = ['fact' => 'namedClassScope', 'class' => $name, 'line' => $class->getStartLine(), ...$entry];
        }

        foreach ($class->getProperties() as $property) {
            array_push($facts, ...$this->propertyFacts($name, $property));
        }

        foreach ($class->getMethods() as $method) {
            $facts[] = $this->declared($name, $method);
            array_push($facts, ...$this->parameterFacts($name, $method));
            array_push($facts, ...$this->callFacts($name, $method));
        }

        return $facts;
    }

    /**
     * What a class that is not abstract names in its #[Scoped]: each class, such as a model or InboxScope, and each
     * resolver scope constant, such as AgentSessionResolver::OF_AGENTS, with the path a scope is given and the
     * models named first, for the rule to judge which may stand there.
     *
     * @return list<array{scope: string, path: string, models: list<string>}>
     */
    private static function namedScopesOf(Class_ $class): array
    {
        if ($class->isAbstract()) {
            return [];
        }

        $scopes = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Scoped::class) {
                    array_push($scopes, ...self::scopeEntriesIn($attribute->args));
                }
            }
        }

        return $scopes;
    }

    /**
     * @param  list<Arg|Node\VariadicPlaceholder>  $arguments
     * @return list<array{scope: string, path: string, models: list<string>}>
     */
    private static function scopeEntriesIn(array $arguments): array
    {
        $values = [];

        foreach ($arguments as $argument) {
            $value = $argument instanceof Arg ? $argument->value : null;
            array_push($values, ...($value instanceof Array_ ? array_column($value->items, 'value') : [$value]));
        }

        $first = $arguments[0] ?? null;
        $models = $first instanceof Arg ? self::classesIn($first->value) : [];
        $entries = [];

        foreach ($values as $value) {
            $scope = self::scopeNameOf($value);

            if ($scope !== '') {
                $entries[] = ['scope' => $scope, 'path' => self::pathOf($value), 'models' => $models];
            }
        }

        return $entries;
    }

    /**
     * The classes a first argument names: one, or each of a list.
     *
     * @return list<string>
     */
    private static function classesIn(Expr $value): array
    {
        $values = $value instanceof Array_ ? array_column($value->items, 'value') : [$value];

        return array_values(array_filter(array_map(self::scopeNameOf(...), $values), self::isClassName(...)));
    }

    private static function isClassName(string $name): bool
    {
        return ! str_contains($name, '::');
    }

    /**
     * The path a built scope is given as its first argument, empty when it reads its usual path.
     */
    private static function pathOf(Expr|null $value = null): string
    {
        $first = $value instanceof Expr\New_ ? ($value->args[0] ?? null) : null;
        $path = $first instanceof Arg ? $first->value : null;

        return $path instanceof Node\Scalar\String_ ? $path->value : '';
    }

    /**
     * The class a scope expression builds or names, or Resolver::CONSTANT for a resolver scope constant.
     */
    private static function scopeNameOf(Expr|null $value = null): string
    {
        return match (true) {
            $value instanceof Expr\New_ && $value->class instanceof Name => $value->class->toString(),
            $value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier => self::constantNameOf($value->class, $value->name),
            default => '',
        };
    }

    private static function constantNameOf(Name $class, Identifier $name): string
    {
        $constant = $name->toString();

        return $constant === 'class' ? $class->toString() : $class->toString().'::'.$constant;
    }

    /**
     * @return list<TypedValue>
     */
    private function propertyFacts(string $class, Property $property): array
    {
        $facts = [];

        foreach ($property->props as $item) {
            $facts[] = self::typed($class, '', $item->name->toString(), 'property', $property->type, $property->attrGroups, $property->getStartLine(), self::varTypeIn($property));
        }

        return $facts;
    }

    /**
     * @return list<TypedValue>
     */
    private function parameterFacts(string $class, ClassMethod $method): array
    {
        $facts = [];
        $methodName = $method->name->toString();

        foreach ($method->params as $parameter) {
            $position = $parameter->flags !== 0 ? 'promoted' : 'parameter';
            $name = self::parameterName($parameter);
            $documentedType = self::parameterTypeIn($method, $name);
            $facts[] = self::typed($class, $methodName, $name, $position, $parameter->type, $parameter->attrGroups, $parameter->getStartLine(), $documentedType);
        }

        return $facts;
    }

    /**
     * @return list<CallOnValue|ThrownRead|StaticCallOn|ScopeCall>
     */
    private function callFacts(string $class, ClassMethod $method): array
    {
        $facts = [];
        $methodName = $method->name->toString();

        foreach (NodeIndex::find($method->stmts ?? [], self::isNamedCall(...)) as $call) {
            /** @var MethodCall|NullsafeMethodCall|StaticCall $call */
            $called = self::identifierOf($call->name);

            if (in_array($called, self::SCOPE_CALLS, true)) {
                $facts[] = ['fact' => 'scope', 'class' => $class, 'line' => $call->getStartLine(), 'called' => $called];
            }

            if ($call instanceof StaticCall) {
                if ($call->class instanceof Name) {
                    $facts[] = ['fact' => 'static', 'class' => $class, 'line' => $call->getStartLine(), 'target' => $call->class->toString(), 'called' => $called, 'isLowercased' => self::isLowercased($call->getArgs())];
                }

                continue;
            }

            $root = self::rootValueOf($call);

            if ($root !== '' && self::isThrownRead($call)) {
                $facts[] = ['fact' => 'thrown', 'class' => $class, 'line' => $call->getStartLine(), 'method' => $methodName, 'name' => $root];
            }

            if ($root !== '' && ! self::isOnAReadResult($call)) {
                $facts[] = ['fact' => 'call', 'class' => $class, 'line' => $call->getStartLine(), 'method' => $methodName, 'name' => $root, 'called' => $called, 'arguments' => count($call->getArgs()), 'isLowercased' => self::isLowercased($call->getArgs())];
            }
        }

        return $facts;
    }

    /**
     * @return DeclaredMethod
     */
    private function declared(string $class, ClassMethod $method): array
    {
        $parameters = [];

        foreach ($method->params as $parameter) {
            $parameters[] = ['name' => self::parameterName($parameter), 'types' => self::typeNames($parameter->type)];
        }

        return ['fact' => 'method', 'class' => $class, 'line' => $method->getStartLine(), 'name' => $method->name->toString(), 'isPublic' => $method->isPublic(), 'isStatic' => $method->isStatic(), 'parameters' => $parameters, 'returns' => self::typeNames($method->returnType)];
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @return TypedValue
     */
    private static function typed(string $class, string $method, string $name, string $position, Node|null $type, array $groups, int $line, string $documentedType): array
    {
        return ['fact' => 'typed', 'class' => $class, 'line' => $line, 'method' => $method, 'name' => $name, 'place' => $position, 'types' => self::typeNames($type), 'resolvesAs' => self::delegateIn($groups), 'documentedType' => $documentedType, 'attributes' => self::attributeNames($groups)];
    }

    /**
     * The delegate class a #[Resolve] names among the attributes, or nothing.
     *
     * @param  array<Node\AttributeGroup>  $groups
     */
    private static function delegateIn(array $groups): string
    {
        $bound = '';

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                $bound = self::delegateOfAttribute($attribute) ?: $bound;
            }
        }

        return $bound;
    }

    /**
     * The delegate an attribute of the Resolve family names: #[Resolve] by its constant, a short form such as
     * #[Optional] or #[Many] by its own; nothing for any other attribute.
     */
    public static function delegateOfAttribute(Attribute $attribute): string
    {
        $name = $attribute->name->toString();

        if ($name === Resolve::class) {
            return self::delegateOf($attribute);
        }

        if (! ParsedFile::extendsType($name, Resolve::class)) {
            return '';
        }

        return new $name()->delegate;
    }

    /**
     * The delegate class a #[Resolve] attribute names; nothing when it names no constant.
     */
    public static function delegateOf(Attribute $attribute): string
    {
        $first = $attribute->args[0]->value ?? null;

        if (! $first instanceof ClassConstFetch || ! $first->class instanceof Name) {
            return '';
        }

        return self::delegateNamedBy($first->class->toString(), self::identifierOf($first->name));
    }

    /**
     * The delegate class a constant names: the class itself for X::class, or what a constant such as
     * ModelResolver::ONE holds.
     */
    private static function delegateNamedBy(string $class, string $constant): string
    {
        if ($constant === 'class') {
            return $class;
        }

        $name = $class.'::'.$constant;

        return defined($name) && is_string(constant($name)) ? constant($name) : '';
    }

    /**
     * The type a method's doc comment gives its parameter, with single spaces, or nothing.
     */
    private static function parameterTypeIn(ClassMethod $method, string $name): string
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $pattern = '/@param\s+(.+?)\s+\$'.self::regexQuote($name, '/').'(?:\s|$)/m';

        return self::regexMatch($pattern, $comment, $match) === 1 ? self::singleSpaced($match[1]) : '';
    }

    /**
     * The type a property's doc comment gives it, with single spaces, or nothing.
     */
    private static function varTypeIn(Property $property): string
    {
        $comment = $property->getDocComment()?->getText() ?? '';

        return self::regexMatch('/@var\s+(.+?)\s*(?:\*\/|$)/m', $comment, $match) === 1 ? self::singleSpaced($match[1]) : '';
    }

    private static function singleSpaced(string $type): string
    {
        return trim((string) self::regexReplace('/\s+/', ' ', $type));
    }

    /**
     * @return list<string>
     */
    private static function typeNames(Node|null $type = null): array
    {
        if ($type === null) {
            return [];
        }

        $names = array_map(self::nameOf(...), NodeIndex::findInstanceOf([$type], Name::class));

        return array_values(array_unique($names));
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @return list<string>
     */
    private static function attributeNames(array $groups): array
    {
        $names = [];

        foreach ($groups as $group) {
            array_push($names, ...array_map(self::attributeName(...), $group->attrs));
        }

        return $names;
    }

    private static function attributeName(Attribute $attribute): string
    {
        return $attribute->name->toString();
    }

    private static function nameOf(Name $name): string
    {
        return $name->toString();
    }

    private static function parameterName(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    private static function isNamedCall(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        return $isCall && $node->name instanceof Identifier && ! $node->isFirstClassCallable();
    }

    private static function identifierOf(Node $name): string
    {
        return $name instanceof Identifier ? $name->toString() : '';
    }

    /**
     * The value a call chain starts from: this.name for a property of the class, the name for a local value, or nothing.
     */
    private static function rootValueOf(Expr $call): string
    {
        $value = $call;

        while ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            $value = $value->var;
        }

        if ($value instanceof PropertyFetch && $value->var instanceof Variable && $value->var->name === 'this' && $value->name instanceof Identifier) {
            return 'this.'.$value->name->toString();
        }

        return $value instanceof Variable && is_string($value->name) && $value->name !== 'this' ? $value->name : '';
    }

    /**
     * Whether a call is made on what a read gave, such as the getOrElse() in resolve()->getOrElse(): no call on a
     * resolver any more.
     */
    private static function isOnAReadResult(MethodCall|NullsafeMethodCall $call): bool
    {
        $value = $call->var;

        while ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            if (in_array(self::identifierOf($value->name), self::READS, true)) {
                return true;
            }

            $value = $value->var;
        }

        return false;
    }

    /**
     * Whether a call is getOrThrow() made straight on resolve(): an option read that throws at once.
     */
    private static function isThrownRead(MethodCall|NullsafeMethodCall $call): bool
    {
        $read = $call->var;
        $isRead = $read instanceof MethodCall && self::identifierOf($read->name) === 'resolve';

        return $isRead && self::identifierOf($call->name) === 'getOrThrow';
    }

    /**
     * Whether an argument lowers its value's case before the read, such as strtolower($id) or Str::lower($id).
     *
     * @param  array<Arg>  $arguments
     */
    private static function isLowercased(array $arguments): bool
    {
        return NodeIndex::findFirst($arguments, self::isLowercasing(...)) !== null;
    }

    private static function isLowercasing(Node $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return in_array(strtolower($node->name->toString()), self::LOWERCASING, true);
        }

        return $node instanceof StaticCall && $node->class instanceof Name && str_ends_with($node->class->toString(), 'Str')
            && $node->name instanceof Identifier && $node->name->toString() === 'lower';
    }

    // ----------[ Tests ]----------

    /**
     * How a model resolver is injected, used and defined: a class names what each resolves as, never calls a maker, a
     * static read or a hand-written scope, and a resolver keeps no method that takes a context or names a lock. It fails on
     * every place it finds.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('each rule is found in the fixture and a rightly shaped class passes', ['tests/Fixtures/ResolverShapes'], [['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver::OF_AUTHOR', 'path' => '', 'models' => []], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'path' => '', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'App\Support\Resolver\Scopes\ActorScope', 'path' => 'noteRecordId', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 26, 'name' => '__construct', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'noteResolver', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'notes', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'absentNote', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'title', 'types' => []]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 27, 'method' => '__construct', 'name' => 'noteResolver', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Lock']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 29, 'method' => '__construct', 'name' => 'notes', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Resolver', 'App\Support\Resolver\Attributes\Scoped', 'App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 33, 'method' => '__construct', 'name' => 'absentNote', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\OptionResolver', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Resolve', 'App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 35, 'method' => '__construct', 'name' => 'title', 'place' => 'promoted', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Lock']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'name' => 'handle', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'note', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'id', 'types' => []]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'note', 'place' => 'parameter', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'id', 'place' => 'parameter', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 41, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 41, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'locked', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'thrown', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.absentNote'], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.absentNote', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 43, 'method' => 'handle', 'name' => 'this.noteResolver', 'called' => 'exists', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 44, 'method' => 'handle', 'name' => 'note', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'scope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 45, 'called' => 'withScope'], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 45, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'withScope', 'isLowercased' => false], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 46, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'one', 'isLowercased' => true], ['fact' => 'scope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 47, 'called' => 'withoutScope'], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 47, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'withoutScope', 'arguments' => 1, 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 22, 'name' => 'modelClass', 'isPublic' => true, 'isStatic' => true, 'parameters' => [], 'returns' => []], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 27, 'name' => 'removed', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['static']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 32, 'name' => 'ownedBy', 'isPublic' => true, 'isStatic' => true, 'parameters' => [['name' => 'owner', 'types' => ['App\Actors\ActorReference']]], 'returns' => ['static']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 32, 'method' => 'ownedBy', 'name' => 'owner', 'place' => 'parameter', 'types' => ['App\Actors\ActorReference'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 34, 'target' => 'static', 'called' => 'locking', 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 37, 'name' => 'titled', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'title', 'types' => []]], 'returns' => ['static']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 37, 'method' => 'titled', 'name' => 'title', 'place' => 'parameter', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 42, 'name' => 'lockedForEditing', 'isPublic' => true, 'isStatic' => true, 'parameters' => [], 'returns' => ['static']], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 44, 'target' => 'static', 'called' => 'locking', 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 47, 'name' => 'restrictToOwner', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['static']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 55, 'name' => 'noteQuery', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['Illuminate\Database\Eloquent\Builder']], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 57, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'called' => 'query', 'isLowercased' => false], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 20, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'path' => '', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 27, 'name' => '__construct', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'notes', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'everyNote', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 28, 'method' => '__construct', 'name' => 'notes', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\CollectionResolver', 'documentedType' => 'NoteRecordResolver<Collection<int, NoteRecord>>', 'attributes' => ['App\Support\Resolver\Attributes\Lock', 'App\Support\Resolver\Attributes\Resolve']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 31, 'method' => '__construct', 'name' => 'everyNote', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\CollectionResolver', 'documentedType' => 'NoteRecordResolver<Collection<int, NoteRecord>>', 'attributes' => ['App\Support\Resolver\Attributes\Scoped', 'App\Support\Resolver\Attributes\Resolve']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 36, 'name' => 'handle', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => []], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 38, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 38, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'removed', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'withTitle', 'arguments' => 1, 'isLowercased' => false], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 40, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'one', 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'exists', 'arguments' => 0, 'isLowercased' => false]]), new FixtureCase('no resolver use breaks a rule', ['tests/Fixtures/ResolverShapes'], [['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver::OF_AUTHOR', 'path' => '', 'models' => []], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'path' => '', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 18, 'scope' => 'App\Support\Resolver\Scopes\ActorScope', 'path' => 'noteRecordId', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 26, 'name' => '__construct', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'noteResolver', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'notes', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'absentNote', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'title', 'types' => []]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 27, 'method' => '__construct', 'name' => 'noteResolver', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Lock']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 29, 'method' => '__construct', 'name' => 'notes', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Resolver', 'App\Support\Resolver\Attributes\Scoped', 'App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 33, 'method' => '__construct', 'name' => 'absentNote', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\OptionResolver', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Resolve', 'App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 35, 'method' => '__construct', 'name' => 'title', 'place' => 'promoted', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Lock']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'name' => 'handle', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'note', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'id', 'types' => []]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'note', 'place' => 'parameter', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => ['App\Support\Resolver\Attributes\Bind']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'id', 'place' => 'parameter', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 41, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 41, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'locked', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'thrown', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.absentNote'], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.absentNote', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 43, 'method' => 'handle', 'name' => 'this.noteResolver', 'called' => 'exists', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 44, 'method' => 'handle', 'name' => 'note', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'scope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 45, 'called' => 'withScope'], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 45, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'withScope', 'isLowercased' => false], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 46, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'one', 'isLowercased' => true], ['fact' => 'scope', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 47, 'called' => 'withoutScope'], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\BrokenNoteHandler', 'line' => 47, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'withoutScope', 'arguments' => 1, 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 22, 'name' => 'modelClass', 'isPublic' => true, 'isStatic' => true, 'parameters' => [], 'returns' => []], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 27, 'name' => 'removed', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['static']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 32, 'name' => 'ownedBy', 'isPublic' => true, 'isStatic' => true, 'parameters' => [['name' => 'owner', 'types' => ['App\Actors\ActorReference']]], 'returns' => ['static']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 32, 'method' => 'ownedBy', 'name' => 'owner', 'place' => 'parameter', 'types' => ['App\Actors\ActorReference'], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 34, 'target' => 'static', 'called' => 'locking', 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 37, 'name' => 'titled', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'title', 'types' => []]], 'returns' => ['static']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 37, 'method' => 'titled', 'name' => 'title', 'place' => 'parameter', 'types' => [], 'resolvesAs' => '', 'documentedType' => '', 'attributes' => []], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 42, 'name' => 'lockedForEditing', 'isPublic' => true, 'isStatic' => true, 'parameters' => [], 'returns' => ['static']], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 44, 'target' => 'static', 'called' => 'locking', 'isLowercased' => false], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 47, 'name' => 'restrictToOwner', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['static']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 55, 'name' => 'noteQuery', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => ['Illuminate\Database\Eloquent\Builder']], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'line' => 57, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'called' => 'query', 'isLowercased' => false], ['fact' => 'namedClassScope', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 20, 'scope' => 'Tests\Fixtures\ResolverShapes\NoteRecord', 'path' => '', 'models' => ['Tests\Fixtures\ResolverShapes\NoteRecord']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 27, 'name' => '__construct', 'isPublic' => true, 'isStatic' => false, 'parameters' => [['name' => 'notes', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']], ['name' => 'everyNote', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver']]], 'returns' => []], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 28, 'method' => '__construct', 'name' => 'notes', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\CollectionResolver', 'documentedType' => 'NoteRecordResolver<Collection<int, NoteRecord>>', 'attributes' => ['App\Support\Resolver\Attributes\Lock', 'App\Support\Resolver\Attributes\Resolve']], ['fact' => 'typed', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 31, 'method' => '__construct', 'name' => 'everyNote', 'place' => 'promoted', 'types' => ['Tests\Fixtures\ResolverShapes\NoteRecordResolver'], 'resolvesAs' => 'App\Support\Resolver\Delegates\CollectionResolver', 'documentedType' => 'NoteRecordResolver<Collection<int, NoteRecord>>', 'attributes' => ['App\Support\Resolver\Attributes\Scoped', 'App\Support\Resolver\Attributes\Resolve']], ['fact' => 'method', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 36, 'name' => 'handle', 'isPublic' => true, 'isStatic' => false, 'parameters' => [], 'returns' => []], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 38, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 38, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'removed', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'resolve', 'arguments' => 0, 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 39, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'withTitle', 'arguments' => 1, 'isLowercased' => false], ['fact' => 'static', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 40, 'target' => 'Tests\Fixtures\ResolverShapes\NoteRecordResolver', 'called' => 'one', 'isLowercased' => false], ['fact' => 'call', 'class' => 'Tests\Fixtures\ResolverShapes\RightlyShapedNoteHandler', 'line' => 42, 'method' => 'handle', 'name' => 'this.notes', 'called' => 'exists', 'arguments' => 0, 'isLowercased' => false]])];
            }

            private const string FIXTURES = 'tests/Fixtures/ResolverShapes';

            private const string LIST = 'Move each read onto a resolver property (.ai/guidelines/reading-records.md).';

            public function test_each_rule_is_found_in_the_fixture_and_a_rightly_shaped_class_passes(): void
            {
                $found = self::findingsIn([base_path(self::FIXTURES)]);
                $rules = array_values(array_unique(array_map(self::ruleOf(...), array_keys($found))));
                sort($rules);

                $this->assertSame([...range(1, 11), ...range(13, 19)], $rules);
                $this->assertSame([], array_filter(array_keys($found), self::isRightlyShapedFixture(...)));
            }

            public function test_no_resolver_use_breaks_a_rule(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::findingsIn($folders), self::LIST);
            }

            /**
             * Every finding as "path: shape n: what", counted.
             *
             * @param  list<string>  $folders
             * @return array<string, int>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverShapeScan::class, $folders) as $path => $facts) {
                    foreach (ResolverShapeRule::faultsOf($facts) as $fault) {
                        $key = self::relativeOf($path).': '.$fault;
                        $found[$key] = ($found[$key] ?? 0) + 1;
                    }
                }

                ksort($found);

                return $found;
            }

            private static function ruleOf(string $finding): int
            {
                preg_match('/: shape (\d+):/', $finding, $match);

                return (int) ($match[1] ?? 0);
            }

            private static function isRightlyShapedFixture(string $finding): bool
            {
                return str_contains($finding, '/RightlyShaped');
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }
        };
    }
}
