<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Http\Pages\Contracts\PageResolver;
use Attribute;
use Illuminate\Container\Container;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Fills a page's property with what its resolver works out. The property's declared type says when: a plain type at
 * once, ClosureLazy only when the prop is sent, OptionalProp only when a partial reload asks for it, DeferProp after
 * the page shows, OnceProp once per client and AlwaysProp on every visit, a partial one too.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class DataResolver implements InjectsPropertyValue
{
    /**
     * The prop types a property may be declared with, each holding the read until Inertia makes it.
     */
    private const array PROP_TYPES = [
        ClosureLazy::class,
        OptionalProp::class,
        DeferProp::class,
        OnceProp::class,
        AlwaysProp::class,
    ];

    /**
     * @param  class-string<PageResolver<mixed>>  $resolver
     */
    public function __construct(public string $resolver) {}

    /**
     * The property's value, or the prop that reads it when Inertia asks.
     */
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $read = $this->read(...);

        return match ($this->propTypeOf($dataProperty)) {
            ClosureLazy::class => Lazy::closure($read),
            OptionalProp::class => new OptionalProp($read),
            DeferProp::class => new DeferProp($read),
            OnceProp::class => new OnceProp($read),
            AlwaysProp::class => new AlwaysProp($read),
            default => $read(),
        };
    }

    /**
     * A value in the payload never replaces the resolver's.
     */
    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }

    /**
     * Works out the value through the resolver, made by the container.
     */
    private function read(): mixed
    {
        $resolver = Container::getInstance()->make($this->resolver);

        return $resolver->resolve();
    }

    /**
     * The prop type the property is declared with, or none for a value sent at once.
     */
    private function propTypeOf(DataProperty $property): string|null
    {
        foreach (self::PROP_TYPES as $type) {
            if ($property->type->type->acceptsType($type)) {
                return $type;
            }
        }

        return null;
    }
}
