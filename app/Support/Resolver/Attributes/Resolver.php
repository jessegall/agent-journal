<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Resolvers\Contracts\ResolvesManyById;
use App\Resolvers\Contracts\ResolvesManyInScope;
use App\Resolvers\Contracts\ResolvesOneById;
use App\Resolvers\Contracts\ResolvesOneInScope;
use App\Resolvers\Contracts\ResolvesOptionalById;
use App\Resolvers\Contracts\ResolvesOptionalInScope;
use App\Resolvers\Contracts\ResolvesPageById;
use App\Resolvers\Contracts\ResolvesPageInScope;
use App\States\Engine\Enums\TypeShape;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\CurrentRecordResolverFactory;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordResolverFactory;
use App\Support\Resolver\RecordScope;
use App\Support\Resolver\Resolver as ResolverContract;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Gives a constructor parameter its resolver. A parameter typed as a subject and a shape, such as
 * UserResolver&OptionResolver, gets the subject's method for that shape, reading the route value of the parameter's name
 * (or of `route`), the subject's current record (`isCurrent`) or a scope (`scope`); one typed as a resolver class is made.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 *
 * @phpstan-type ByIdContract ResolvesOneById<Model>|ResolvesOptionalById<Model>|ResolvesManyById<Model>|ResolvesPageById<Model>
 * @phpstan-type InScopeContract ResolvesOneInScope<Model>|ResolvesOptionalInScope<Model>|ResolvesManyInScope<Model>|ResolvesPageInScope<Model>
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class Resolver extends AbstractResolver implements ContextualAttribute
{
    private const array SHAPES = [
        RecordResolver::class,
        OptionResolver::class,
        CollectionResolver::class,
        PaginatorResolver::class,
    ];

    /**
     * For each shape, the contract a subject offers it by and its method, reading one record id.
     */
    private const array METHODS_BY_ID = [
        RecordResolver::class => [ResolvesOneById::class, 'oneById'],
        OptionResolver::class => [ResolvesOptionalById::class, 'optionalById'],
        CollectionResolver::class => [ResolvesManyById::class, 'manyById'],
        PaginatorResolver::class => [ResolvesPageById::class, 'pageById'],
    ];

    /**
     * For each shape, the contract a subject offers it by and its method, reading a scope.
     */
    private const array METHODS_IN_SCOPE = [
        RecordResolver::class => [ResolvesOneInScope::class, 'oneInScope'],
        OptionResolver::class => [ResolvesOptionalInScope::class, 'optionalInScope'],
        CollectionResolver::class => [ResolvesManyInScope::class, 'manyInScope'],
        PaginatorResolver::class => [ResolvesPageInScope::class, 'pageInScope'],
    ];

    private Container $container;

    private Request $request;

    private ReflectedParameter $parameter;

    /**
     * @param  class-string<RecordScope<*>>|null  $scope
     */
    public function __construct(
        public readonly string|null $route = null,
        public readonly bool $isCurrent = false,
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
        $untyped = ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
        $type = $this->parameter->type()->getOrThrow($untyped);

        if ($type->namesClass() && Reflector::extendsType($type->name(), ResolverContract::class)) {
            return $this->container->make($type->name());
        }

        return $this->madeBySubject($type);
    }

    /**
     * @return ResolverContract<mixed>
     */
    private function madeBySubject(DeclaredType $type): ResolverContract
    {
        $subject = $this->subjectOf($type);
        $shape = $this->shapeOf($type);

        if ($this->isCurrent) {
            return $this->currentOf($subject, $shape);
        }

        if ($this->scope !== null) {
            return $this->inScope($subject, $shape, $this->scope);
        }

        return $this->byRouteId($subject, $shape);
    }

    /**
     * @param  class-string<ModelResolver<mixed>>  $subject
     * @param  class-string  $shape
     * @return ResolverContract<mixed>
     */
    private function currentOf(string $subject, string $shape): ResolverContract
    {
        $hasOtherInput = $this->route !== null || $this->scope !== null;

        if ($hasOtherInput) {
            throw ResolverInjectionRefused::conflictingInputs($this->parameter->name());
        }

        if (! Reflector::extendsType($subject, CurrentRecordResolverFactory::class)) {
            throw ResolverInjectionRefused::shapeNotOffered($subject, $shape);
        }

        $resolver = $subject::current();

        if (! Reflector::of($shape)->isInstance($resolver)) {
            throw ResolverInjectionRefused::shapeNotOffered($subject, $shape);
        }

        return $resolver;
    }

    /**
     * @param  class-string<ModelResolver<mixed>>  $subject
     * @param  class-string  $shape
     * @param  class-string<RecordScope<*>>  $class
     * @return ResolverContract<mixed>
     */
    private function inScope(string $subject, string $shape, string $class): ResolverContract
    {
        if ($this->route !== null) {
            throw ResolverInjectionRefused::conflictingInputs($this->parameter->name());
        }

        $scope = $this->container->make($class);

        return $this->madeBySubjectMethod($subject, $shape, self::METHODS_IN_SCOPE, $scope);
    }

    /**
     * @param  class-string<ModelResolver<mixed>>  $subject
     * @param  class-string  $shape
     * @return ResolverContract<mixed>
     */
    private function byRouteId(string $subject, string $shape): ResolverContract
    {
        $key = $this->route ?? $this->parameter->name();
        $id = $this->request->route($key);

        if (! is_string($id) || $id === '') {
            throw ResolverInjectionRefused::routeValueMissing($key);
        }

        return $this->madeBySubjectMethod($subject, $shape, self::METHODS_BY_ID, $id);
    }

    /**
     * The resolver the subject's method for the shape makes from the input; a page method is given the requested page
     * first.
     *
     * @param  class-string<ModelResolver<mixed>>  $subject
     * @param  class-string  $shape
     * @param  array<class-string, array{class-string<ByIdContract|InScopeContract>, string}>  $methods
     * @return ResolverContract<mixed>
     */
    private function madeBySubjectMethod(string $subject, string $shape, array $methods, mixed $input): ResolverContract
    {
        [$contract, $method] = $methods[$shape];

        if (! Reflector::extendsType($subject, $contract)) {
            throw ResolverInjectionRefused::shapeNotOffered($subject, $shape);
        }

        $arguments = $shape === PaginatorResolver::class ? [$this->requestedPage(), $input] : [$input];

        return $subject::$method(...$arguments);
    }

    /**
     * The record subject the intersection names: an abstract ModelResolver that makes resolvers of one model.
     *
     * @return class-string<ModelResolver<mixed>>
     */
    private function subjectOf(DeclaredType $type): string
    {
        foreach ($this->memberNamesOf($type) as $name) {
            if ($this->isRecordSubject($name)) {
                return $name;
            }
        }

        throw ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
    }

    /**
     * The result shape the intersection names.
     *
     * @return class-string
     */
    private function shapeOf(DeclaredType $type): string
    {
        foreach ($this->memberNamesOf($type) as $name) {
            if (in_array($name, self::SHAPES, true)) {
                return $name;
            }
        }

        throw ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
    }

    /**
     * @return list<string>
     */
    private function memberNamesOf(DeclaredType $type): array
    {
        if ($type->shape !== TypeShape::Intersection || count($type->members) !== 2) {
            throw ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
        }

        return array_map(self::nameOf(...), $type->members);
    }

    private static function nameOf(DeclaredType $member): string
    {
        return $member->name();
    }

    /**
     * @phpstan-assert-if-true class-string<ModelResolver<mixed>> $name
     */
    private function isRecordSubject(string $name): bool
    {
        $isFactory = Reflector::extendsType($name, RecordResolverFactory::class);

        return $isFactory && Reflector::extendsType($name, ModelResolver::class);
    }

    private function requestedPage(): RecordPage
    {
        return RecordPage::fromRequest($this->request);
    }
}
