<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\Resolver as ResolverContract;
use App\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ModelResolverConfiguration;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Gives a constructor parameter its resolver. A model resolver marked #[Resolve], such as UserResolver, reads
 * through that delegate the route value of the parameter's name (or of `route`) or a scope (`scope`); one typed as a
 * resolver class, such as AuthenticatedUserResolver, is made.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class Resolver extends AbstractResolver implements ContextualAttribute
{
    private Container $container;

    private Request $request;

    private ReflectedParameter $parameter;

    /**
     * @param  class-string<RecordScope<*>>|null  $scope
     */
    public function __construct(
        public readonly string|null $route = null,
        public readonly string|null $scope = null,
    ) {}

    /**
     * The container's way in: the resolver for the parameter this attribute marks.
     *
     * @param  self<mixed>  $attribute
     */
    public static function forParameter(self $attribute, Container $container, object $parameter): mixed
    {
        $bound = clone $attribute;
        $bound->container = $container;
        $bound->request = $container->make(Request::class);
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
            $named = $this->parameter->attributesImplementing(Resolve::class)->first();

            if ($named->isEmpty()) {
                return $target::injected(ModelResolverConfiguration::unlocked());
            }

            return $target::delegateTo($this->delegateOf($named->get()->delegate));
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

    /**
     * The delegate selecting the records of the attribute's scope, or else the record of the route's id.
     *
     * @param  class-string<ModelResolverDelegate<mixed>>  $delegate
     * @return ModelResolverDelegate<mixed>
     */
    private function delegateOf(string $delegate): ModelResolverDelegate
    {
        if ($this->scope === null) {
            return $delegate::byId($this->routeId());
        }

        if ($this->route !== null) {
            throw ResolverInjectionRefused::conflictingInputs($this->parameter->name());
        }

        return $delegate::inScope($this->container->make($this->scope));
    }

    private function routeId(): string
    {
        $key = $this->route ?? $this->parameter->name();
        $id = $this->request->route($key);

        if ($this->hasInvalidRecordId($id)) {
            throw ResolverInjectionRefused::routeValueMissing($key);
        }

        return $id;
    }

    private function hasParameter(): bool
    {
        return isset($this->parameter);
    }

    /** @phpstan-assert-if-false =string $id */
    private function hasInvalidRecordId(mixed $id): bool
    {
        return ! is_string($id) || $id === '';
    }
}
