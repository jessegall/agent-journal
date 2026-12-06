<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Resolvers\Contracts\SubjectResolver;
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
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\ResolverOptions;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Gives a constructor parameter its resolver. A parameter typed as a subject and a shape, such as
 * UserResolver&OptionResolver, gets the subject's method for that shape, reading the route value of the parameter's name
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
     * For each shape, the subject's method that reads one record id.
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
     * @param  Closure | class-string | list<Closure | class-string> | null  $factory  makes the resolver: a closure, a
     *                                                                                 resolver class or an invokable class, given the inputs of the resolver whose constructor holds it by name; a
     *                                                                                 list is a chain whose next link is made from the value the link before it resolves to
     */
    public function __construct(
        public readonly string|null $route = null,
        public readonly string|null $scope = null,
        public readonly Closure|string|array|null $factory = null,
        public readonly bool $lock = false,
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
        if ($this->factory !== null) {
            return $this->madeByFactory($this->factory);
        }

        $untyped = ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
        $type = $this->parameter->type()->getOrThrow($untyped);

        if ($type->namesClass() && ResolverFactory::isSubjectResolver($type->name())) {
            /**
             * @var class-string<ModelResolver<mixed>> $subject isSubjectResolver has just checked it
             */
            $subject = $type->name();

            return $subject::injected(new ResolverOptions($this->lock));
        }

        if ($type->namesClass() && Reflector::extendsType($type->name(), ResolverContract::class)) {
            /**
             * @var class-string<ResolverContract<mixed>> $resolverClass extendsType has just checked it
             */
            $resolverClass = $type->name();

            return ResolverFactory::make($resolverClass);
        }

        return $this->madeBySubject($type);
    }

    /**
     * @param  Closure | class-string | list<Closure | class-string>  $factory
     * @return ResolverContract<mixed>
     */
    private function madeByFactory(Closure|string|array $factory): ResolverContract
    {
        $made = ResolverFactory::fromFactory($factory, []);

        if (! $made instanceof ResolverContract) {
            throw ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
        }

        return $made;
    }

    /**
     * @return ResolverContract<mixed>
     */
    private function madeBySubject(DeclaredType $type): ResolverContract
    {
        $unshaped = ResolverInjectionRefused::notSubjectAndShape($this->parameter->name());
        $subject = ResolverFactory::subjectOf($type)->getOrThrow($unshaped);
        $shape = ResolverFactory::shapeOf($type)->getOrThrow($unshaped);

        if ($this->scope !== null) {
            return $this->inScope($subject, $shape, $this->scope);
        }

        return $this->byRouteId($subject, $shape);
    }

    /**
     * @param  class-string<SubjectResolver<Model>>  $subject
     * @param  class-string<RecordScope<*>>  $class
     * @return ResolverContract<mixed>
     */
    private function inScope(string $subject, string $shape, string $class): ResolverContract
    {
        if ($this->route !== null) {
            throw ResolverInjectionRefused::conflictingInputs($this->parameter->name());
        }

        $scope = $this->container->make($class);

        return $this->madeBySubjectMethod($subject, $shape, ResolverFactory::METHODS_IN_SCOPE, $scope);
    }

    /**
     * @param  class-string<SubjectResolver<Model>>  $subject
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
     * @param  class-string<SubjectResolver<Model>>  $subject
     * @param  array<string, string>  $methods
     * @return ResolverContract<mixed>
     */
    private function madeBySubjectMethod(string $subject, string $shape, array $methods, mixed $input): ResolverContract
    {
        $method = $methods[$shape];

        $arguments = $shape === PaginatorResolver::class ? [
            $this->requestedPage(),
            $input,
        ] : [$input];

        return $subject::$method(...$arguments);
    }

    private function requestedPage(): RecordPage
    {
        return RecordPage::fromRequest($this->request);
    }
}
