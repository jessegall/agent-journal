<?php

declare(strict_types=1);

namespace App\Http\Components\Component;

use App\Web\Creation\SurfaceAttributeMap;
use App\Web\Creation\SurfacePayload;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
abstract class Component extends Data
{
    protected const string RENDERER = '';

    #[Computed]
    public readonly string $renderer;

    public function __construct(public readonly string $key)
    {
        $this->renderer = static::renderer();
    }

    final public static function rendererPath(): string
    {
        return static::RENDERER;
    }

    final public static function renderer(): string
    {
        return ComponentRenderers::registered()->wireKey(static::class);
    }

    final public static function hydrate(SurfacePayload $payload): static
    {
        Container::getInstance()->make(SurfaceAttributeMap::class)
            ->forType(static::class)
            ->assertStructuralKeys($payload);

        return static::factory()->withoutMagicalCreation()->from($payload);
    }

    /** @return iterable<Component> */
    public function builtChildren(): iterable
    {
        return [];
    }

    public function assertContent(string $path, bool $isInForm): void {}

    public function hostsFields(): bool
    {
        return false;
    }
}
