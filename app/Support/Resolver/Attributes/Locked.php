<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ReadRestriction;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;

/**
 * Gives a subject resolver parameter its resolver, whose makers read their records under a lock until the transaction
 * ends: for update unless the read asks to share keys or to skip what another worker holds.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Locked implements ContextualAttribute
{
    public function __construct(public ReadLock $mode = ReadLock::Update) {}

    /**
     * The container's way in: the subject resolver the marked parameter is typed as, reading under this lock.
     *
     * @return ModelResolver<mixed>
     */
    public static function forParameter(self $attribute, Container $container, object $parameter): ModelResolver
    {
        $reflected = Reflector::containerParameter($parameter);
        $refusal = ResolverInjectionRefused::notSubjectAndShape($reflected->name());
        $type = $reflected->type()->getOrThrow($refusal);

        if (! $type->namesClass() || ! ResolverFactory::isSubjectResolver($type->name())) {
            throw $refusal;
        }

        /**
         * @var class-string<ModelResolver<mixed>> $subject isSubjectResolver has just checked it
         */
        $subject = $type->name();
        $options = ReadRestriction::lockedAs($attribute->mode);

        return $subject::injected($options);
    }
}
