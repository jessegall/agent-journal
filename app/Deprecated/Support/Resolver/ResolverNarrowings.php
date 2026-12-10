<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Exceptions\NarrowingUnknown;
use App\Deprecated\Support\Resolver\Scopes\ClosureScope;
use App\Deprecated\Support\Resolver\Scopes\RefusingClosureScope;
use Illuminate\Database\Eloquent\Attributes\Scope as ScopeAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use App\Deprecated\Support\Resolver\Narrowing;

/**
 * The narrowings a model's resolver answers: each scope the model marks #[ResolverNarrowing], or keeps for time, by
 * its own name, and each relation to a root model, of<Relation>($id) for a belongsTo and for<Model>($id) otherwise.
 * The resolver's generated @method lines name the same narrowings for the editor and PHPStan.
 *
 * @deprecated
 */
final class ResolverNarrowings
{
    /**
     * The time scopes every resolver answers where its model has them.
     */
    public const array TIME_SCOPES = [
        'createdBefore',
        'createdAfter',
        'updatedSince',
        'oldestFirst',
        'newestFirst',
    ];

    /**
     * A method body that only returns a relation of a named model, with string arguments at most.
     */
    private const string PLAIN_RELATION = '/^return \$this->(belongsTo|hasMany|hasOne|belongsToMany)\([A-Za-z\\\\]+::class(?:,\s*\'[^\']*\')*\);$/';

    /**
     * Each model's narrowings, worked out once per process.
     *
     * @var array<class-string<Model>, array<string, Narrowing>>
     */
    private static array $known = [];

    /**
     * The scope the narrowing of that name applies with the values given, refused by the model's missing<Name> where
     * the model names one.
     *
     * @param  class-string<Model>  $model
     * @param  list<mixed>  $values
     */
    public static function scopeOf(string $model, string $name, array $values): Scope
    {
        $narrowing = self::of($model)[$name] ?? throw NarrowingUnknown::on($model, $name);
        $target = $narrowing->target;

        if ($narrowing->isRelation) {
            return new ClosureScope(
                static fn (JournalBuilder $query, string $id) => $query->whereRelatedKey($target, $id),
                ...$values,
            );
        }

        $scope = new ClosureScope(
            static fn (JournalBuilder $query, mixed ...$given) => $query->scopes([$target => $given]),
            ...$values,
        );
        $refusal = 'missing'.ucfirst($name);

        if (! method_exists($model, $refusal)) {
            return $scope;
        }

        return new RefusingClosureScope($scope, static fn () => $model::$refusal(...$values));
    }

    /**
     * Each narrowing of the model, by its name.
     *
     * @param  class-string<Model>  $model
     * @return array<string, Narrowing>
     */
    public static function of(string $model): array
    {
        return self::$known[$model] ??= [
            ...self::scopeNarrowingsOf($model),
            ...self::relationNarrowingsOf($model),
        ];
    }

    /**
     * The model's scopes a resolver answers by their own name.
     *
     * @param  class-string<Model>  $model
     * @return array<string, Narrowing>
     */
    private static function scopeNarrowingsOf(string $model): array
    {
        $narrowings = [];
        $hasTimestamps = new $model()->usesTimestamps();

        foreach (new ReflectionClass($model)->getMethods() as $method) {
            $isTime = in_array($method->getName(), self::TIME_SCOPES, true);

            if (self::isNarrowingScope($method) && ($hasTimestamps || ! $isTime)) {
                $values = array_slice($method->getParameters(), 1);
                $narrowings[$method->getName()] = new Narrowing($method->getName(), false, $values);
            }
        }

        return $narrowings;
    }

    private static function isNarrowingScope(ReflectionMethod $method): bool
    {
        // A scope that only loads a relationship is no narrowing: a resolver loads with #[Load].
        if ($method->getAttributes(ScopeAttribute::class) === [] || str_starts_with($method->getName(), 'loading')) {
            return false;
        }

        $isTime = in_array($method->getName(), self::TIME_SCOPES, true);

        return $isTime || $method->getAttributes(ResolverNarrowing::class) !== [];
    }

    /**
     * The model's relations to root models as narrowings: of<Relation> for a belongsTo, for<Model> otherwise, or
     * for<Relation> where two relations reach the same model.
     *
     * @param  class-string<Model>  $model
     * @return array<string, Narrowing>
     */
    private static function relationNarrowingsOf(string $model): array
    {
        $relations = self::rootRelationsOf($model);
        $counts = [];

        foreach ($relations as [, $isBelongsTo, $related]) {
            $counts[$related] = ($counts[$related] ?? 0) + ($isBelongsTo ? 0 : 1);
        }

        $narrowings = [];

        foreach ($relations as [$method, $isBelongsTo, $related]) {
            $short = class_basename($related);
            $plainNames = [lcfirst($short), Str::plural(lcfirst($short))];
            $isPlain = $counts[$related] === 1 || in_array($method, $plainNames, true);
            $forName = $isPlain ? 'for'.$short : 'for'.ucfirst($method);
            $name = $isBelongsTo ? 'of'.ucfirst($method) : $forName;
            $parameter = $isBelongsTo ? $method.'Id' : lcfirst($short).'Id';
            $narrowings[$name] ??= new Narrowing($method, true, [], $parameter);
        }

        return $narrowings;
    }

    /**
     * Each plain relation method of the model that reaches a root model: its name, whether it is a belongsTo, and the
     * related model.
     *
     * @param  class-string<Model>  $model
     * @return list<array{string, bool, string}>
     */
    private static function rootRelationsOf(string $model): array
    {
        $instance = new $model();
        $relations = [];

        foreach (new ReflectionClass($model)->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! self::isPlainRelation($method)) {
                continue;
            }

            $relation = $instance->{$method->getName()}();
            $related = $relation->getRelated();

            if ($related instanceof RootModel) {
                $relations[] = [$method->getName(), $relation instanceof BelongsTo, $related::class];
            }
        }

        return $relations;
    }

    /**
     * Whether the method only returns one relation of a named model, as written: return $this->belongsTo(Project::class).
     * A relation narrowed further, such as an inbox's active members, is no narrowing of the resolver.
     */
    private static function isPlainRelation(ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();
        $isRelation = $type instanceof ReflectionNamedType && is_a($type->getName(), Relation::class, true);

        if (! $isRelation || $method->getNumberOfRequiredParameters() > 0 || $method->isStatic()) {
            return false;
        }

        $lines = file((string) $method->getFileName()) ?: [];
        $start = (int) $method->getStartLine();
        $length = (int) $method->getEndLine() - $start + 1;
        $source = implode('', array_slice($lines, $start - 1, $length));
        $body = Str::betweenFirst($source, '{', '}');

        return preg_match(self::PLAIN_RELATION, trim($body)) === 1;
    }
}
