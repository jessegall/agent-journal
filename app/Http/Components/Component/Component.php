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

    /** Builds the component under its key in the page tree, with the renderer its class declares. */
    public function __construct(public readonly string $key)
    {
        $this->renderer = static::renderer();
    }

    /** The path of the renderer this class or a parent declares, relative to its owner's components. */
    final public static function rendererPath(): string
    {
        return static::RENDERER;
    }

    /** The renderer's key on the wire, as the app's registered owners name it. */
    final public static function renderer(): string
    {
        return ComponentRenderers::registered()->wireKey(static::class);
    }

    /** Builds the component back from the payload a surface sent. */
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

    /** Refuses content this component may not hold at the path; a component with no limits holds anything. */
    public function assertContent(string $path, bool $isInForm): void {}

    /** Whether this component places form fields inside it. */
    public function hostsFields(): bool
    {
        return false;
    }
}
