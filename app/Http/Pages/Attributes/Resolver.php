<?php

declare(strict_types=1);

namespace App\Http\Pages\Attributes;

use App\Http\Pages\Props\DeepMergeValue;
use App\Http\Pages\Resolver as PropertyResolver;
use Attribute;
use Illuminate\Container\Container;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\MergeProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * Fills a data property with what its resolver resolves; the property's own casts, such as DataCollectionOf, then
 * turn that value into the property's type. A property typed with a lazy or Inertia prop type (InertiaLazy, MergeProp,
 * OnceProp and the like) gets that type over a closure, which makes and asks the resolver only when the prop is sent.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Resolver implements InjectsPropertyValue
{
    /**
     * The Inertia props a property can be typed with; each takes the callable that works out its value first. The
     * TypeScript types leave them out, as they leave out Spatie's lazies, so a page's type shows only the value.
     */
    public const array VALUE_TYPES = [
        OptionalProp::class,
        DeferProp::class,
        OnceProp::class,
        DeepMergeValue::class,
        MergeProp::class,
        AlwaysProp::class,
    ];

    /**
     * @param  class-string<PropertyResolver<mixed>>  $resolver
     */
    public function __construct(public string $resolver) {}

    /**
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<Data>  $creationContext
     */
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $lazyType = $dataProperty->type->lazyType;

        if ($lazyType !== null) {
            return $this->lazyOf($lazyType);
        }

        $valueType = $this->declaredValueType($dataProperty);

        if ($valueType === null) {
            return $this->read();
        }

        return new $valueType($this->read(...));
    }

    /**
     * The Spatie lazy of the type the property declares, which makes the resolver only when the prop is sent.
     *
     * @param  class-string  $lazyType
     */
    private function lazyOf(string $lazyType): mixed
    {
        return match ($lazyType) {
            ClosureLazy::class => Lazy::closure($this->read(...)),
            InertiaLazy::class => Lazy::inertia($this->read(...)),
            InertiaDeferred::class => Lazy::inertiaDeferred($this->read(...)),
            default => $this->read(),
        };
    }

    /**
     * The Inertia prop type the property's type names, if it names one.
     *
     * @return class-string<OptionalProp|DeferProp|OnceProp|MergeProp|AlwaysProp>|null
     */
    private function declaredValueType(DataProperty $dataProperty): string|null
    {
        $declared = array_keys($dataProperty->type->getAcceptedTypes());

        return array_find(self::VALUE_TYPES, fn (string $type): bool => in_array($type, $declared, true));
    }

    private function read(): mixed
    {
        $resolver = Container::getInstance()->make($this->resolver);

        return $resolver->resolve();
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return false;
    }
}
