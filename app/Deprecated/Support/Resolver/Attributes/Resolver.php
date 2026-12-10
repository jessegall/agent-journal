<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Attributes;

use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Contracts\Resolver as ResolverContract;
use App\Deprecated\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ModelResolverConfiguration;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a constructor parameter its resolver: a model resolver, such as UserResolver, injected unlocked, or a resolver
 * class, such as AuthenticatedUserResolver, made.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class Resolver extends AbstractResolver implements ContextualAttribute
{
    private ReflectedParameter $parameter;

    /**
     * The container's way in: the resolver for the parameter this attribute marks.
     *
     * @param  self<mixed>  $attribute
     */
    public static function forParameter(self $attribute, Container $container, object $parameter): mixed
    {
        $bound = clone $attribute;
        $bound->parameter = Reflector::containerParameter($parameter);

        return $bound->resolve();
    }

    /**
     * @return T
     */
    protected function resolveValue(): mixed
    {
        if (! $this->hasParameter()) {
            throw ResolverInjectionRefused::notBound();
        }

        // @phpstan-ignore return.type (the injected value is the resolver the parameter's type asks for)
        return $this->resolverForParameter();
    }

    /**
     * @return ResolverContract<mixed>
     */
    private function resolverForParameter(): ResolverContract
    {
        $untyped = ResolverInjectionRefused::untypedParameter($this->parameter->name());
        $type = $this->parameter->type()->getOrThrow($untyped);

        if ($this->isTargetResolverType($type)) {
            /**
             * @var class-string<ModelResolver<mixed, Model>> $target isTargetResolver has just checked it
             */
            $target = $type->name();

            return $target::injected(ModelResolverConfiguration::unlocked());
        }

        if ($this->isResolverType($type)) {
            /**
             * @var class-string<ResolverContract<mixed>> $resolverClass extendsType has just checked it
             */
            $resolverClass = $type->name();

            return ResolverFactory::make($resolverClass);
        }

        throw $untyped;
    }

    private function isTargetResolverType(DeclaredType $type): bool
    {
        return $type->namesClass() && ResolverFactory::isTargetResolver($type->name());
    }

    private function isResolverType(DeclaredType $type): bool
    {
        return $type->namesClass() && Reflector::extendsType($type->name(), ResolverContract::class);
    }

    private function hasParameter(): bool
    {
        return isset($this->parameter);
    }
}
