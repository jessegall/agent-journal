<?php

declare(strict_types=1);

namespace App\Http\Pages\Attributes;

use App\Http\Pages\Resolver as PropertyResolver;
use Attribute;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Fills a data property with what its resolver resolves; the property's own casts, such as DataCollectionOf, then
 * turn that value into the property's type.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Resolver implements InjectsPropertyValue
{
    /**
     * @param  class-string<PropertyResolver<mixed>>  $resolver
     */
    public function __construct(public string $resolver, public bool $isLazy = false) {}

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
        if ($this->isLazy) {
            return Lazy::closure($this->read(...));
        }

        return $this->read();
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
