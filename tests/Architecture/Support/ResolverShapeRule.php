<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Judges what ResolverShapeScan found in a file against the seventeen rules on how a model resolver is injected, used
 * and defined, and names each fault as "rule n: what".
 */
final class ResolverShapeRule
{
    /**
     * For each delegate #[ResolvesAs] may name, the result a resolver's doc type gives, with %s for the model.
     */
    private const array RESULT_TYPES = [
        OneResolver::class => '%s',
        OptionResolver::class => 'Option<%s>',
        CollectionResolver::class => 'Collection<int, %s>',
        PaginatorResolver::class => 'LengthAwarePaginator<int, %s>',
    ];

    private const array READS = ['resolve', 'exists'];

    /**
     * The static reads by id a class may make on a resolver, and the static way to a locking one.
     */
    private const array READS_BY_ID = ['one', 'option', 'collection', 'paginator', 'locking'];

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
        $scopedModels = self::scopedModelsOf($facts);

        foreach ($facts as $fact) {
            $class = (string) $fact['class'];

            if ($class === '') {
                continue;
            }

            array_push($faults, ...match ($fact['fact']) {
                'typed' => self::injectionFaults($fact, $scopedModels),
                'call' => self::callFaults($fact, $typed),
                'thrown' => self::thrownFaults($fact, $facts),
                'static' => self::staticFaults($fact),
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
     * The short names of the models each class declares scopes for.
     *
     * @param  list<array<string, mixed>>  $facts
     * @return array<string, list<string>>
     */
    private static function scopedModelsOf(array $facts): array
    {
        $models = [];

        foreach ($facts as $fact) {
            if ($fact['fact'] === 'classScope') {
                $models[$fact['class']][] = class_basename($fact['model']);
            }
        }

        return $models;
    }

    /**
     * Rules 1 to 5, 15 and 16: where a model resolver is injected, what it resolves as and where its scopes stand.
     *
     * @param  array<string, mixed>  $fact
     * @param  array<string, list<string>>  $scopedModels
     * @return list<string>
     */
    private static function injectionFaults(array $fact, array $scopedModels): array
    {
        if (self::isResolverClass($fact['class'])) {
            return [];
        }

        $resolver = self::modelResolverAmong($fact['types']);
        $attributes = $fact['attributes'];
        $name = '$'.$fact['name'];

        if ($resolver === '') {
            return in_array(Locked::class, $attributes, true) ? ["rule 5: #[Locked] on {$name}, which is no model resolver"] : [];
        }

        $short = class_basename($resolver);
        $faults = [];

        $isUnmigrated = in_array(ResolverAttribute::class, $attributes, true)
            || (in_array(Locked::class, $attributes, true) && ! in_array(Bind::class, $attributes, true));
        $implied = $isUnmigrated || $fact['place'] !== 'promoted' ? '' : ModelResolver::ONE;
        $delegate = $fact['resolvesAs'] === '' ? $implied : $fact['resolvesAs'];
        $expected = self::documentedTypeOf($resolver, $delegate);

        if ($expected === '') {
            $faults[] = "rule 1: {$short} {$name} has no #[ResolvesAs]";
        }

        if ($expected !== '' && $fact['documentedType'] !== $expected) {
            $faults[] = "rule 16: {$short} {$name} is not documented as {$expected}";
        }

        if (in_array(ResolverAttribute::class, $attributes, true)) {
            $faults[] = "rule 2: #[Resolver] on {$short} {$name}";
        }

        if (str_ends_with($fact['class'], 'Handler') && $fact['place'] !== 'promoted') {
            $faults[] = "rule 3: {$short} {$name} is no promoted constructor property";
        }

        if (str_ends_with(strtolower($fact['name']), 'resolver')) {
            $faults[] = "rule 4: {$short} {$name} ends in Resolver";
        }

        $model = Str::beforeLast($short, 'Resolver');
        $isClassScoped = in_array($model, $scopedModels[$fact['class']] ?? [], true);

        if (in_array(Scoped::class, $attributes, true) && ! $isClassScoped) {
            $faults[] = "rule 15: #[Scoped] on {$short} {$name} replaces no class list";
        }

        return $faults;
    }

    /**
     * The doc type a model resolver has when it resolves as the delegate, such as AgentResolver<Option<Agent>>; nothing
     * for no delegate or one #[ResolvesAs] may not name.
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
     * Rules 6 and 9: a call on an injected resolver.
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

        if (! $isRead && ! self::isNarrowingOfResolver($resolver, $fact['called'], $fact['arguments'])) {
            $faults[] = "rule 6: {$short}->{$fact['called']}() is a maker";
        }

        if ($fact['isLowercased']) {
            $faults[] = "rule 9: {$short}->{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Rule 17: an option read that throws at once, where the resolver should resolve as one record.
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
                return ["rule 17: \${$typed['name']} resolves as an option and throws at once: resolve it as one record"];
            }
        }

        return [];
    }

    /**
     * Rules 8 and 9: a static call on a model resolver outside resolvers, other than a read by id.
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
        $faults = in_array($fact['called'], self::READS_BY_ID, true) ? [] : ["rule 8: {$short}::{$fact['called']}()"];

        if ($fact['isLowercased']) {
            $faults[] = "rule 9: {$short}::{$fact['called']}() reads an id the caller lowered";
        }

        return $faults;
    }

    /**
     * Rules 7 and 10: a hand-written scope, or a scope left out.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function scopeFaults(array $fact): array
    {
        if ($fact['called'] === 'withoutScope') {
            return ['rule 10: withoutScope()'];
        }

        return self::isResolverClass($fact['class']) ? [] : ['rule 7: withScope()'];
    }

    /**
     * Rules 11 to 14: a public method a model resolver declares.
     *
     * @param  array<string, mixed>  $fact
     * @return list<string>
     */
    private static function definitionFaults(array $fact): array
    {
        if (! self::isModelResolver($fact['class']) || ! $fact['isPublic']) {
            return [];
        }

        $name = $fact['name'];
        $faults = [];

        if (array_filter($fact['parameters'], self::isContextParameter(...)) !== []) {
            $faults[] = "rule 11: {$name}() takes a context a scope gives";
        }

        if (! $fact['isStatic'] && $fact['parameters'] !== []) {
            $faults[] = "rule 12: narrowing {$name}() takes an argument";
        }

        if (preg_match(self::LOCK_OR_PURPOSE_WORD, $name) === 1) {
            $faults[] = "rule 13: {$name}() names a lock, a purpose or of";
        }

        if (str_starts_with($name, 'restrict')) {
            $faults[] = "rule 14: {$name}() restricts";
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
     * Whether a call is the resolver's own narrowing: a public instance method of its own file that takes nothing.
     */
    private static function isNarrowingOfResolver(string $resolver, string $called, int $arguments): bool
    {
        if ($arguments !== 0 || ! self::isModelResolver($resolver)) {
            return false;
        }

        $declaration = Reflector::of($resolver);

        if (! $declaration->hasMethod($called)) {
            return false;
        }

        $method = $declaration->method($called);
        $isInResolverFile = $method->fileName()->getOrElse('') === $declaration->fileName()->getOrElse('-');

        return $isInResolverFile && $method->isPublicInstance() && $method->parameters() === [];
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
