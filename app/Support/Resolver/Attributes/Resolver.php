<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\Resolver as ResolverContract;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ReadRestriction;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Gives a constructor parameter its resolver. A parameter typed as a target and a shape, such as
 * UserResolver&OptionResolver, gets the target's method for that shape, reading the route value of the parameter's name
 * (or of `route`) or a scope (`scope`); one typed as a resolver class, such as AuthenticatedUserResolver, is made.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class Resolver extends AbstractResolver implements ContextualAttribute
{
    /**
     * For each shape, the target's method that reads one record id.
     */
    private const array METHODS_BY_ID = [
        RecordResolver::class => 'oneById',
        OptionResolver::class => 'optionalById',
        CollectionResolver::class => 'manyById',
        PaginatorResolver::class => 'pageById',
    ];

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
        if (! isset($this->parameter)) {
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
        $untyped = ResolverInjectionRefused::notTargetAndShape($this->parameter->name());
        $type = $this->parameter->type()->getOrThrow($untyped);

        if ($type->namesClass() && ResolverFactory::isTargetResolver($type->name())) {
            /**
             * @var class-string<ModelResolver<mixed>> $target isTargetResolver has just checked it
             */
            $target = $type->name();

            return $target::injected(ReadRestriction::unlocked());
        }

        if ($type->namesClass() && Reflector::extendsType($type->name(), ResolverContract::class)) {
            /**
             * @var class-string<ResolverContract<mixed>> $resolverClass extendsType has just checked it
             */
            $resolverClass = $type->name();

            return ResolverFactory::make($resolverClass);
        }

        return $this->madeByTarget($type);
    }

    /**
     * @return ResolverContract<mixed>
     */
    private function madeByTarget(DeclaredType $type): ResolverContract
    {
        $unshaped = ResolverInjectionRefused::notTargetAndShape($this->parameter->name());
        $target = ResolverFactory::targetOf($type)->getOrThrow($unshaped);
        $shape = ResolverFactory::shapeOf($type)->getOrThrow($unshaped);

        if ($this->scope !== null) {
            return $this->inScope($target, $shape, $this->scope);
        }

        return $this->byRouteId($target, $shape);
    }

    /**
     * @param  class-string<TargetResolver<Model>>  $target
     * @param  class-string<RecordScope<*>>  $class
     * @return ResolverContract<mixed>
     */
    private function inScope(string $target, string $shape, string $class): ResolverContract
    {
        if ($this->route !== null) {
            throw ResolverInjectionRefused::conflictingInputs($this->parameter->name());
        }

        $scope = $this->container->make($class);

        return $this->madeByTargetMethod($target, $shape, ResolverFactory::METHODS_IN_SCOPE, $scope);
    }

    /**
     * @param  class-string<TargetResolver<Model>>  $target
     * @return ResolverContract<mixed>
     */
    private function byRouteId(string $target, string $shape): ResolverContract
    {
        $key = $this->route ?? $this->parameter->name();
        $id = $this->request->route($key);

        if (! is_string($id) || $id === '') {
            throw ResolverInjectionRefused::routeValueMissing($key);
        }

        return $this->madeByTargetMethod($target, $shape, self::METHODS_BY_ID, $id);
    }

    /**
     * The resolver the target's method for the shape makes from the input; a page method is given the requested page
     * first.
     *
     * @param  class-string<TargetResolver<Model>>  $target
     * @param  array<string, string>  $methods
     * @return ResolverContract<mixed>
     */
    private function madeByTargetMethod(string $target, string $shape, array $methods, mixed $input): ResolverContract
    {
        $method = $methods[$shape];

        $arguments = $shape === PaginatorResolver::class ? [
            $this->requestedPage(),
            $input,
        ] : [$input];

        return $target::$method(...$arguments);
    }

    private function requestedPage(): RecordPage
    {
        return RecordPage::fromRequest($this->request);
    }
}
