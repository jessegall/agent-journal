<?php

declare(strict_types=1);

namespace App\Web\Creation;

use Illuminate\Container\Container;
use Illuminate\Contracts\Support\Arrayable;
use Spatie\LaravelData\Data;

/** @implements Arrayable<string, mixed> */
final readonly class SurfacePayload implements Arrayable
{
    /** @param array<string, mixed> $fields */
    public function __construct(private SurfaceContext $context, private array $fields) {}

    public function context(): SurfaceContext
    {
        return $this->context;
    }

    /**
     * @template TInput of Data
     *
     * @param  class-string<TInput>  $type
     * @return TInput
     */
    public function validatedInput(string $type): Data
    {
        Container::getInstance()->make(SurfaceAttributeMap::class)
            ->forType($type)
            ->assertStructuralKeys($this);

        return $type::factory()->withoutMagicalCreation()->alwaysValidate()->from($this);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->fields;
    }
}
