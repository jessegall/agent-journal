<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\ReflectedParameter;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a class declares for the resolvers it is built with: each model's scopes on the class, replaced for one
 * parameter by the scopes that parameter declares, and the lock a parameter is marked with.
 */
final readonly class ClassScopeDeclaration
{
    private const array SINGLE_RECORD_DELEGATES = [ModelResolver::ONE, ModelResolver::OPTION];

    /**
     * @param  list<Scoped>  $declarations  the class's own, each naming its model
     */
    public function __construct(private array $declarations) {}

    /**
     * What the reader of the parameter carries: its scopes, checked against the target, and its lock.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     */
    public function optionsFor(ReflectedParameter $parameter, string $target, ResolverContext $context): ModelResolverConfiguration
    {
        $locked = $parameter->attributes(Locked::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ModelResolverConfiguration::unlocked());
        $scopes = new ScopeTargetValidator($target)->validate($this->scopesFor($parameter, $target));

        return $options->withScopes($scopes, $context);
    }

    /**
     * The parameter's own scopes when it declares them, else every scope the class declares for the target's model,
     * and with them the id the parameter is bound to. With none of these, a parameter that resolves as one record or
     * an option reads the record whose id the command carries under the model's own name.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesFor(ReflectedParameter $parameter, string $target): array
    {
        $parameterScopes = $parameter->attributes(Scoped::class)->first();
        $bound = $parameter->attributes(Bind::class)->first();
        $scopes = $parameterScopes->isDefined() ? $parameterScopes->get()->scopes() : $this->classScopesFor($target);

        if ($bound->isDefined()) {
            return [...$scopes, $bound->get()->scope()];
        }

        $isUnscoped = $scopes === [] && $parameterScopes->isEmpty();

        return $isUnscoped && self::resolvesAsSingleRecord($parameter) ? [self::targetScopeOf($target)] : $scopes;
    }

    /**
     * Every scope the class declares for the target's model.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    private function classScopesFor(string $target): array
    {
        $scopes = [];

        foreach ($this->declarations as $declaration) {
            if ($declaration->model()->getOrElse('') === $target::modelClass()) {
                array_push($scopes, ...$declaration->scopes());
            }
        }

        return $scopes;
    }

    /**
     * Whether the parameter resolves as a single record, one or an option, which with no scope of its own reads the
     * command's target.
     */
    private static function resolvesAsSingleRecord(ReflectedParameter $parameter): bool
    {
        $resolved = $parameter->attributes(ResolvesAs::class)->first();

        if ($resolved->isEmpty()) {
            return ! ResolverFactory::isLockedForMakers($parameter);
        }

        return in_array($resolved->get()->delegate, self::SINGLE_RECORD_DELEGATES, true);
    }

    /**
     * The scope of the record the command targets: the id the command carries for the target's model, such as taskId
     * for a task.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     */
    private static function targetScopeOf(string $target): IdScope
    {
        $property = lcfirst(class_basename($target::modelClass())).'Id';

        return new IdScope(new EntryValue("command.{$property}"));
    }

    private static function lockedAs(Locked $locked): ModelResolverConfiguration
    {
        return ModelResolverConfiguration::lockedAs($locked->mode);
    }
}
