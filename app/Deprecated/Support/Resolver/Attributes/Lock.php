<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Attributes;

use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ModelResolverConfiguration;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a resolver parameter's records under a lock until the transaction ends.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Lock implements ContextualAttribute
{
    public function __construct(public ReadLock $mode = ReadLock::Update) {}

    /**
     * The container's way in: the target resolver the marked parameter is typed as, reading under this lock; the
     * whole reader when the parameter carries other resolver attributes too.
     *
     * @return Resolver<mixed>
     */
    public static function forParameter(self $attribute, Container $container, object $parameter): Resolver
    {
        $reflected = Reflector::containerParameter($parameter);

        if (ResolverFactory::hasReaderAttributes($reflected)) {
            return ResolverFactory::forParameter($parameter);
        }

        return $attribute->injectedTargetOf($reflected);
    }

    /**
     * The target resolver the parameter is typed as, reading under this lock.
     *
     * @return ModelResolver<mixed, Model>
     */
    private function injectedTargetOf(ReflectedParameter $reflected): ModelResolver
    {
        $refusal = ResolverInjectionRefused::untypedParameter($reflected->name());
        $type = $reflected->type()->getOrThrow($refusal);

        if (self::hasNoTargetResolver($type)) {
            throw $refusal;
        }

        /**
         * @var class-string<ModelResolver<mixed, Model>> $target isTargetResolver has just checked it
         */
        $target = $type->name();
        $options = ModelResolverConfiguration::lockedAs($this->mode);

        return $target::injected($options);
    }

    private static function hasNoTargetResolver(DeclaredType $type): bool
    {
        return ! $type->namesClass() || ! ResolverFactory::isTargetResolver($type->name());
    }
}
