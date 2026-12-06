<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\ReflectedParameter;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes a class declares for the resolvers it is built with: each model's scopes on the class, replaced for one
 * parameter by the scopes that parameter declares, and the lock a parameter is marked with.
 */
final readonly class ClassScopeDeclaration
{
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
        $locked = $parameter->attributes(Lock::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ModelResolverConfiguration::unlocked());
        $declared = $this->scopesFor($parameter, $target, $context->subject());
        $scopes = new ScopeTargetValidator($target)->validate($declared);

        return $options->withScopes($scopes, $context);
    }

    /**
     * The parameter's own scopes when it declares them, else every scope the class declares for the target's model,
     * and with them the id its #[Bind] names. A parameter without a bind is bound to no id.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @param  string  $subject  the name of the entry value handed to the method, such as command
     * @return list<Scope | class-string<Scope>>
     */
    public function scopesFor(ReflectedParameter $parameter, string $target, string $subject): array
    {
        $bound = $parameter->attributes(Bind::class)->first();
        $scopes = $this->declaredScopesFor($parameter, $target);

        if ($bound->isEmpty()) {
            return $scopes;
        }

        return [...$scopes, $bound->get()->scopeFor($parameter->name(), $subject)];
    }

    /**
     * The scope that loads the relationships the parameter's #[Load] names, none without one.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope>
     */
    private static function loadScopesFor(ReflectedParameter $parameter, string $target): array
    {
        $loaded = $parameter->attributes(Load::class)->first();

        return $loaded->map(static fn (Load $load) => [$load->scopeFor($target::modelClass())])->getOrElse([]);
    }

    /**
     * The parameter's own scopes when it declares them, else those the class declares for the target's model, and
     * with them the scope that loads what its #[Load] names.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope | class-string<Scope>>
     */
    private function declaredScopesFor(ReflectedParameter $parameter, string $target): array
    {
        $loading = self::loadScopesFor($parameter, $target);

        foreach ($parameter->attributes(Scoped::class)->first() as $scoped) {
            return [...$scoped->scopes(), ...$loading];
        }

        return [...$this->classScopesFor($target), ...$loading];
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

    private static function lockedAs(Lock $locked): ModelResolverConfiguration
    {
        return ModelResolverConfiguration::lockedAs($locked->mode);
    }
}
