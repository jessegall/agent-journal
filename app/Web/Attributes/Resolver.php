<?php

declare(strict_types=1);

namespace App\Web\Attributes;

use App\Web\Attributes\Concerns\InjectsSurfaceValue;
use App\Web\Contracts\PropertyResolver;
use App\Web\Creation\SurfaceContext;
use Attribute;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Support\DataProperty;

#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Resolver implements InjectsPropertyValue
{
    use InjectsSurfaceValue;

    /** @param class-string<PropertyResolver<mixed>> $type */
    public function __construct(public string $type) {}

    private function read(SurfaceContext $context, DataProperty $property): mixed
    {
        return Container::getInstance()->make($this->type)->resolve($context);
    }
}
