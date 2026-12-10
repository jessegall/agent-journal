<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Attributes;

use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Deprecated\Support\Resolver\Scopes\LoadScope;
use Attribute;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Loads the named relationships of a resolver parameter's records in the same read, so the class that walks them
 * loads none one by one.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Load implements ContextualAttribute
{
    /**
     * @var list<string>
     */
    public array $relationships;

    public function __construct(string ...$relationships)
    {
        $this->relationships = array_values($relationships);
    }

    /**
     * The scope that loads the relationships, for a resolver of the model.
     *
     * @param  class-string<Model>  $model
     *
     * @throws ResolverInjectionRefused when the model declares no relationship of a name
     */
    public function scopeFor(string $model): LoadScope
    {
        foreach ($this->relationships as $relationship) {
            if (! self::declaresRelationship($model, $relationship)) {
                throw ResolverInjectionRefused::unknownRelationship($model, $relationship);
            }
        }

        return new LoadScope($this->relationships);
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function declaresRelationship(string $model, string $relationship): bool
    {
        $declaration = Reflector::of($model);

        if (! $declaration->hasMethod($relationship)) {
            return new $model()->relationResolver($model, $relationship) !== null;
        }

        foreach ($declaration->method($relationship)->returnType() as $returned) {
            return $returned->namesClass() && Reflector::matchesType($returned->name(), Relation::class);
        }

        return false;
    }
}
