<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ModelResolverConfiguration;

/**
 * What a resolver parameter declares beside its shape (doc 279): the lock it reads under and the relations it loads.
 * Which records it reads is narrowed where it is read, never declared here.
 *
 * @deprecated
 */
final readonly class ClassScopeDeclaration
{
    /**
     * The declaration of a class's resolver parameters.
     *
     * @param  Reflector<object>  $class
     */
    public static function of(Reflector $class): self
    {
        return new self();
    }

    /**
     * What the reader of the parameter carries: the scope that loads its relations, and its lock.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     */
    public function optionsFor(ReflectedParameter $parameter, string $target, ResolverContext $context): ModelResolverConfiguration
    {
        $locked = $parameter->attributes(Lock::class)->first();
        $options = $locked->map(self::lockedAs(...))->getOrElse(ModelResolverConfiguration::unlocked());
        $declared = $this->scopesFor($parameter, $target);
        $scopes = new ScopeTargetValidator($target)->validate($declared);

        return $options->withScopes($scopes, $context);
    }

    /**
     * The scope that loads the relations the parameter's #[Load] names, none without one.
     *
     * @param  class-string<ModelResolver<mixed, Model>>  $target
     * @return list<Scope>
     */
    public function scopesFor(ReflectedParameter $parameter, string $target): array
    {
        $loaded = $parameter->attributes(Load::class)->first();

        return $loaded->map(static fn (Load $load) => [$load->scopeFor($target::modelClass())])->getOrElse([]);
    }

    private static function lockedAs(Lock $locked): ModelResolverConfiguration
    {
        return ModelResolverConfiguration::lockedAs($locked->mode);
    }
}
