<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ModelResolverConfiguration;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a resolver parameter's records under a lock until the transaction ends. On a handler class it names the
 * resolver of the record its command names, locked before the handler runs: #[Lock(InboxResolver::class)] reads
 * inboxId.
 */
#[Attribute(
    Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE,
)]
final readonly class Lock implements ContextualAttribute
{
    /**
     * @param  ReadLock|class-string  $mode  the lock of the marked resolver, or on a class the model resolver of the
     *                                       record it locks
     * @param  string|null  $id  on a class, the command's value that holds the record's id; the model's name with Id
     *                           when none is given
     */
    public function __construct(public ReadLock|string $mode = ReadLock::Update, public string|null $id = null) {}

    /**
     * The lock the read takes: the mode given, for update on a class.
     */
    public function readLock(): ReadLock
    {
        if ($this->mode instanceof ReadLock) {
            return $this->mode;
        }

        return ReadLock::Update;
    }

    /**
     * On a class, the reader of the record it locks: the resolver it names, reading one record by the command's id.
     *
     * @return ModelResolver<mixed, Model>
     */
    public function readerIn(ResolverContext $context): ModelResolver
    {
        $resolver = $this->resolverClass();
        $id = $context->value(new Bind($this->idName($resolver)));

        return $resolver::one((string) $id)->locked($this->readLock());
    }

    /**
     * On a class, the resolver of the record it locks.
     *
     * @return class-string<ModelResolver<mixed, Model>>
     */
    public function resolverClass(): string
    {
        /**
         * @var class-string<ModelResolver<mixed, Model>> $resolver a lock on a class names its resolver
         */
        $resolver = $this->mode instanceof ReadLock ? ModelResolver::class : $this->mode;

        return $resolver;
    }

    /**
     * Whether it stands on a class: it names a resolver instead of a lock mode.
     */
    public function isClassLock(): bool
    {
        return is_string($this->mode);
    }

    /**
     * @phpstan-assert-if-true !null $this->id
     */
    private function namesId(): bool
    {
        return $this->id !== null;
    }

    /**
     * @param  class-string<ModelResolver<mixed, Model>>  $resolver
     */
    private function idName(string $resolver): string
    {
        if ($this->namesId()) {
            return $this->id;
        }

        $model = class_basename($resolver::modelClass());

        return lcfirst($model).'Id';
    }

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
        $options = ModelResolverConfiguration::lockedAs($this->readLock());

        return $target::injected($options);
    }

    private static function hasNoTargetResolver(DeclaredType $type): bool
    {
        return ! $type->namesClass() || ! ResolverFactory::isTargetResolver($type->name());
    }
}
