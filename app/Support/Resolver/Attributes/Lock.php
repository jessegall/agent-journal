<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ModelResolverConfiguration;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a target resolver parameter its resolver, whose makers read their records under a lock until the transaction
 * ends: for update unless the read asks to share keys or to skip what another worker holds.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Lock implements ContextualAttribute
{
    public function __construct(public ReadLock $mode = ReadLock::Update) {}

    /**
     * The container's way in: the target resolver the marked parameter is typed as, reading under this lock.
     *
     * @return ModelResolver<mixed, Model>
     */
    public static function forParameter(self $attribute, Container $container, object $parameter): ModelResolver
    {
        $reflected = Reflector::containerParameter($parameter);
        $refusal = ResolverInjectionRefused::untypedParameter($reflected->name());
        $type = $reflected->type()->getOrThrow($refusal);

        if (self::hasNoTargetResolver($type)) {
            throw $refusal;
        }

        /**
         * @var class-string<ModelResolver<mixed, Model>> $target isTargetResolver has just checked it
         */
        $target = $type->name();
        $options = ModelResolverConfiguration::lockedAs($attribute->mode);

        return $target::injected($options);
    }

    private static function hasNoTargetResolver(DeclaredType $type): bool
    {
        return ! $type->namesClass() || ! ResolverFactory::isTargetResolver($type->name());
    }
}
