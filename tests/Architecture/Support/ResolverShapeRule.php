<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\EntryPath;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\KeyQueryResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Judges what ResolverShapeScan found in a file against the rules on how a model resolver is injected, used
 * and defined, and names each fault as "rule n: what".
 */
final class ResolverShapeRule
{
    /**
     * For each delegate a #[Resolve] may name, the result a resolver's doc type gives, with %s for the model.
     */
    private const array RESULT_TYPES = [
        OneResolver::class => '%s',
        OptionResolver::class => 'Option<%s>',
        CollectionResolver::class => 'Collection<int, %s>',
        PaginatorResolver::class => 'LengthAwarePaginator<int, %s>',
        KeyQueryResolver::class => 'JournalBuilder<covariant Model>',
    ];

    private const array READS = ['resolve', 'exists', 'locked'];

    /**
     * The static reads by id a class may make on a resolver.
     */
    private const array READS_BY_ID = ['one', 'option', 'collection'];

    /**
     * The end of the file name of a resolver's generated scope trait, written by tools/refactor resolver-scopes.
     */
    private const string SCOPE_TRAIT_SUFFIX = 'Scopes.php';

    /**
     * The types a resolver never hands out: a query is narrowed only by the resolver's own scopes.
     */
    private const array QUERY_TYPES = [EloquentBuilder::class, QueryBuilder::class, Relation::class];

    private const array CONTEXT_TYPES = ['ActorReference', 'User', 'Agent', 'Project', 'AgentSession'];

    private const array CONTEXT_NAMES = ['projectId', 'agentId', 'sessionId', 'actorId'];

    private const string LOCK_OR_PURPOSE_WORD = '/locked|forUpdate|keyShared|(?:^of|Of)(?:[A-Z]|$)/i';

    /**
     * @param  list<array<string, mixed>>  $facts
     * @return list<string>
     */
    public static function faultsOf(array $facts): array
    {
        $faults = [];
        $typed = self::typedValuesOf($facts);

        foreach ($facts as $fact) {
            $class = (string) $fact['class'];

            if ($class === '') {
                continue;
            }

            array_push($faults, ...match ($fact['fact']) {
                'typed' => self::injectionFaults($fact),
                'call' => self::callFaults($fact, $typed),
                'thrown' => self::thrownFaults($fact, $facts),
                'static' => self::staticFaults($fact),
                'namedClassScope' => self::classScopeFaults($fact),
                'scope' => self::scopeFaults($fact),
                'method' => self::definitionFaults($fact),
                default => [],
            });
        }

        return $faults;
    }

    /**
     * The types of each value a class names, by class, method and name: this.name for a property, method.name for a
     * parameter.
     *
     * @param  list<array<string, mixed>>  $facts
     * @return array<string, list<string>>
     */
    private static function typedValuesOf(array $facts): array
    {
        $typed = [];

        foreach ($facts as $fact) {
            if ($fact['fact'] !== 'typed') {
                continue;
            }

            if ($fact['place'] !== 'parameter') {
                $typed[$fact['class'].'|this.'.$fact['name']] = $fact['types'];
            }

            if ($fact['place'] !== 'property') {
                $typed[$fact['class'].'|'.$fact['method'].'.'.$fact['name']] = $fact['types'];
            }
        }

        return $typed;
    }

    /**
     * Shapes 1 to 5 and 16: where a model resolver is injected and what it resolves as.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function injectionFaults(array $fact): array
    {
        if (self::isResolverClass($fact['class'])) {
            return [];
        }

        $resolver = self::modelResolverAmong($fact['types']);
        $attributes = $fact['attributes'];
        $name = '$'.$fact['name'];

        if ($resolver === '') {
            return in_array(Lock::class, $attributes, true) ? ["shape 5: #[Lock] on {$name}, which is no model resolver"] : [];
        }

        $short = class_basename($resolver);
        $faults = [];

        $isUnmigrated = in_array(ResolverAttribute::class, $attributes, true);
        $isBoundParameter = $fact['place'] === 'parameter' && in_array(EntryPath::class, $attributes, true);
        $isInjected = $fact['place'] === 'promoted' || $isBoundParameter;
        $implied = $isUnmigrated || ! $isInjected ? '' : ModelResolver::ONE;
        $delegate = $fact['resolvesAs'] === '' ? $implied : $fact['resolvesAs'];
        $expected = self::documentedTypeOf($resolver, $delegate);

        if ($expected === '') {
            $faults[] = "shape 1: {$short} {$name} is a target for makers";
        }

        if ($expected !== '' && $fact['documentedType'] !== $expected) {
            $faults[] = "shape 16: {$short} {$name} is not documented as {$expected}";
        }

        if (in_array(ResolverAttribute::class, $attributes, true)) {
            $faults[] = "shape 2: #[Resolver] on {$short} {$name}";
        }

        if (str_ends_with($fact['class'], 'Handler') && $fact['place'] !== 'promoted') {
            $faults[] = "shape 3: {$short} {$name} is no promoted constructor property";
        }

        if (str_ends_with(strtolower($fact['name']), 'resolver')) {
            $faults[] = "shape 4: {$short} {$name} ends in Resolver";
        }

        return $faults;
    }

    /**
     * Shape 15: above a class that is not abstract only a ClassScope stands; any other scope narrows what one class
     * reads and stands on the property that reads it.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function classScopeFaults(array $fact): array
    {
        $scope = (string) $fact['scope'];
        $isConstant = str_contains($scope, '::');
        $isPropertyScope = Reflector::matchesType($scope, Scope::class) && ! Reflector::matchesType($scope, ClassScope::class);

        $short = class_basename($scope);

        if ($isConstant || $isPropertyScope) {
            return ["shape 15: #[Scoped({$short})] above {$fact['class']} is no ClassScope: put it on the property"];
        }

        $boundModel = self::modelBoundBy($scope, (string) $fact['path'], $fact['models']);

        if ($boundModel !== '') {
            return ["shape 18: #[Scoped({$short})] above {$fact['class']} reads the {$boundModel} the command is about: #[Bind] it"];
        }

        return [];
    }

    /**
     * The model among those named whose own id the scope reads, such as InboxScope's inboxId for Inbox or Chat; empty
     * when it reads no named model's own id.
     *
     * @param  list<string>  $models
     */
    private static function modelBoundBy(string $scope, string $path, array $models): string
    {
        if (! Reflector::matchesType($scope, SourcedScope::class)) {
            return '';
        }

        $source = ($path === '' ? new $scope() : new $scope($path))->source;
        $read = $source instanceof EntryPath ? $source->path : '';

        foreach ($models as $model) {
            foreach (Reflector::of($model)->lineage() as $type) {
                $idName = lcfirst(class_basename($type->name())).'Id';

                if ($idName === $read) {
                    return class_basename($model);
                }
            }
        }

        return '';
    }

    /**
     * The doc type a model resolver has when it resolves as the delegate, such as AgentResolver<Option<Agent>>; nothing
     * for no delegate or one a #[Resolve] may not name.
     */
    public static function documentedTypeOf(string $resolver, string $delegate): string
    {
        if (! array_key_exists($delegate, self::RESULT_TYPES) || ! self::isModelResolver($resolver)) {
            return '';
        }

        $model = class_basename($resolver::modelClass());
        $result = sprintf(self::RESULT_TYPES[$delegate], $model);

        return class_basename($resolver)."<{$result}>";
    }

    /**
     * Shapes 6 and 9: a call on an injected resolver.
     *
     * @param  array<string, mixed>  $fact
     * @param  array<string, list<string>>  $typed
     * @return list<string>
     */
    private static function callFaults(array $fact, array $typed): array
    {
        if (self::isResolverClass($fact['class'])) {
            return [];
        }

        $value = str_starts_with($fact['name'], 'this.') ? $fact['name'] : $fact['method'].'.'.$fact['name'];
        $resolver = self::modelResolverAmong($typed[$fact['class'].'|'.$value] ?? []);

        if ($resolver === '') {
            return [];
        }

        $short = class_basename($resolver);
        $faults = [];
        $isRead = in_array($fact['called'], self::READS, true);

        if (! $isRead && ! self::isNarrowingOfResolver($resolver, $fact['called'])) {
            $faults[] = "shape 6: {$short}->{$fact['called']}() is a maker";
        }

        if ($fact['isLowercased']) {
            $faults[] = "shape 9: {$short}->{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Shape 17: an option read that throws at once, where the resolver should resolve as one record.
     *
     * @param  array<string, mixed>  $fact
     * @param  list<array<string, mixed>>  $facts
     * @return list<string>
     */
    private static function thrownFaults(array $fact, array $facts): array
    {
        foreach ($facts as $typed) {
            $isValue = $typed['fact'] === 'typed' && $typed['class'] === $fact['class'] && 'this.'.$typed['name'] === $fact['name'];

            if ($isValue && $typed['resolvesAs'] === ModelResolver::OPTION) {
                return ["shape 17: \${$typed['name']} resolves as an option and throws at once: resolve it as one record"];
            }
        }

        return [];
    }

    /**
     * Shapes 8 and 9: a static call on a model resolver outside resolvers, other than a read by id.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function staticFaults(array $fact): array
    {
        $isModelResolver = self::isModelResolver($fact['target']);

        if (self::isResolverClass($fact['class']) || ! $isModelResolver) {
            return [];
        }

        $short = class_basename($fact['target']);
        $faults = in_array($fact['called'], self::READS_BY_ID, true) ? [] : ["shape 8: {$short}::{$fact['called']}()"];

        if ($fact['isLowercased']) {
            $faults[] = "shape 9: {$short}::{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Shapes 7 and 10: a hand-written scope, or a scope left out.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function scopeFaults(array $fact): array
    {
        if ($fact['called'] === 'withoutScope') {
            return ['shape 10: withoutScope()'];
        }

        return self::isResolverClass($fact['class']) ? [] : ['shape 7: withScope()'];
    }

    /**
     * Shape 20: any method a model resolver declares itself; shapes 11 to 19: a public one.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function definitionFaults(array $fact): array
    {
        $isOwnRefusal = in_array($fact['name'], ['missing', 'modelClass'], true);
        $isMachinery = str_starts_with($fact['class'], 'App\\Support\\Resolver\\');

        // A resolver holds nothing written by hand: its narrowings are generated from its model (doc 279).
        if (self::isModelResolver($fact['class']) && ! $isOwnRefusal && ! $isMachinery) {
            return ["shape 20: {$fact['name']}() is written by hand in a resolver: make it a relation or a marked scope of the model"];
        }

        if (! self::isModelResolver($fact['class']) || ! $fact['isPublic']) {
            return [];
        }

        $name = $fact['name'];
        $faults = [];

        if (array_filter($fact['parameters'], self::isContextParameter(...)) !== []) {
            $faults[] = "shape 11: {$name}() takes a context a scope gives";
        }

        if (preg_match(self::LOCK_OR_PURPOSE_WORD, $name) === 1) {
            $faults[] = "shape 13: {$name}() names a lock, a purpose or of";
        }

        if (str_starts_with($name, 'restrict')) {
            $faults[] = "shape 14: {$name}() restricts";
        }

        $isTakingQuery = array_filter($fact['parameters'], self::isQueryParameter(...)) !== [];
        $isHandingOutQuery = array_filter($fact['returns'], self::isQueryType(...)) !== [];

        if ($isHandingOutQuery && ! $isTakingQuery) {
            $faults[] = "shape 19: {$name}() hands out a query: narrow it with a scope of the resolver";
        }

        return $faults;
    }

    /**
     * @param  array{name: string, types: list<string>}  $parameter
     */
    private static function isContextParameter(array $parameter): bool
    {
        $shortTypes = array_map(class_basename(...), $parameter['types']);

        return in_array($parameter['name'], self::CONTEXT_NAMES, true) || array_intersect(self::CONTEXT_TYPES, $shortTypes) !== [];
    }

    /**
     * Whether a call is the resolver's own narrowing: a public instance method of its own file that takes nothing, or
     * one its generated scope trait writes for a model scope, which takes the scope's values.
     */
    private static function isNarrowingOfResolver(string $resolver, string $called): bool
    {
        if (! self::isModelResolver($resolver)) {
            return false;
        }

        $declaration = Reflector::of($resolver);

        if (! $declaration->hasMethod($called)) {
            return false;
        }

        $method = $declaration->method($called);
        $file = $method->fileName()->getOrElse('');
        $isInResolverFile = $file === $declaration->fileName()->getOrElse('-');
        $scopeTraitFile = class_basename($resolver).self::SCOPE_TRAIT_SUFFIX;
        $isGenerated = str_ends_with($file, DIRECTORY_SEPARATOR.$scopeTraitFile);
        $isOwnNarrowing = $isInResolverFile;

        return $method->isPublicInstance() && ($isOwnNarrowing || $isGenerated);
    }

    /**
     * Whether a parameter takes a query, which a method that only narrows a query it is handed may return.
     *
     * @param  array{name: string, types: list<string>}  $parameter
     */
    private static function isQueryParameter(array $parameter): bool
    {
        return array_filter($parameter['types'], self::isQueryType(...)) !== [];
    }

    /**
     * Whether a return type is a query: a builder or a relationship.
     */
    private static function isQueryType(string $type): bool
    {
        foreach (self::QUERY_TYPES as $query) {
            if (Reflector::exists($type) && Reflector::matchesType($type, $query)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $types
     */
    private static function modelResolverAmong(array $types): string
    {
        foreach ($types as $type) {
            if (self::isModelResolver($type)) {
                return $type;
            }
        }

        return '';
    }

    /**
     * @phpstan-assert-if-true class-string<ModelResolver<mixed, Model>> $name
     */
    private static function isModelResolver(string $name): bool
    {
        return Reflector::exists($name) && Reflector::extendsType($name, ModelResolver::class);
    }

    private static function isResolverClass(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, Resolver::class);
    }
}
