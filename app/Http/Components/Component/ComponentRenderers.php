<?php

declare(strict_types=1);

namespace App\Http\Components\Component;

use App\CorePages;
use App\Exceptions\ClientKeyRepeated;
use App\Http\Components\Stack\Stack;
use App\Http\Components\Slot\SlotReference;
use App\Http\Components\Notice\Notice;
use App\Http\Components\Page\RecipePage;
use App\Http\Components\Tabs\Tabs;
use App\Navigation\Declarations\DomainClient;
use App\Support\ClientDeclarations;
use App\Http\Components\Layout\LayoutPartData;
use App\Terminals\Enums\LayoutTag;
use App\Web\Creation\Exceptions\InvalidSurfacePolicy;
use Illuminate\Container\Container;
use ReflectionClass;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

final readonly class ComponentRenderers
{
    /** @param array<class-string<Component>, RendererBinding> $bindings */
    private function __construct(public array $bindings) {}

    public static function registered(): self
    {
        return Container::getInstance()->make(ClientDeclarations::class)->renderers();
    }

    /** @param list<DomainClient> $owners */
    public static function of(array $owners): self
    {
        $guest = CorePages::loginOwner();
        $core = DomainClient::declaring(
            'Core',
            $guest->namespace,
            $guest->scriptFolder,
            types: [
                Stack::class,
                SlotReference::class,
                Notice::class,
                RecipePage::class,
                Tabs::class,
                ...array_map(fn (LayoutTag $tag) => $tag->component(), LayoutTag::cases()),
            ],
        );
        $classes = [];

        foreach ([$core, $guest, ...$owners] as $owner) {
            foreach ($owner->nativeParts as $part) {
                if (! is_subclass_of($part, Component::class)
                    || new ReflectionClass($part)->getAttributes(NativeRenderer::class) === []) {
                    throw InvalidSurfacePolicy::at($part, 'A native part must declare a typed native renderer.');
                }
            }

            $types = [
                ...$owner->types,
                ...$owner->nativeParts,
                ...array_map(fn ($page) => $page->surface->type, $owner->pages),
                ...array_column($owner->sections, 'dataClass'),
            ];

            foreach ($owner->pages as $page) {
                array_push($types, ...array_column($page->componentSlots, 'type'));

                if ($page->window !== null) {
                    $types[] = $page->window->type;
                }
            }

            foreach (array_unique($types) as $type) {
                if (! is_subclass_of($type, Component::class)) {
                    continue;
                }

                if (isset($classes[$type])) {
                    throw ClientKeyRepeated::inDomain($owner->key, 'renderer type', $type);
                }

                $classes[$type] = $owner;
            }
        }

        $bindings = [];
        $keys = [];

        foreach ($classes as $class => $owner) {
            $reflection = new ReflectionClass($class);

            if (! $owner->owns($class) || $reflection->isAbstract()) {
                throw InvalidSurfacePolicy::at($class, 'The declaring owner must register a concrete component.');
            }

            if ($reflection->getAttributes(TypeScript::class) === []) {
                throw InvalidSurfacePolicy::at($class, 'A component needs a generated browser type.');
            }

            $constant = $reflection->getReflectionConstant('RENDERER');
            assert($constant !== false);
            $view = $constant->getDeclaringClass()->getName();
            $viewOwner = $classes[$view] ?? throw InvalidSurfacePolicy::at($class, 'Register the renderer owner.');
            $path = $class::rendererPath();
            $native = new ReflectionClass($view)->getAttributes(NativeRenderer::class) !== [];

            if ($native && ! $reflection->hasProperty('props')) {
                throw InvalidSurfacePolicy::at($class, 'A native renderer needs typed props.');
            }

            $binding = new RendererBinding(
                $viewOwner->key,
                $path,
                $viewOwner->rendererFile($path),
                $native,
                is_subclass_of($view, LayoutPartData::class),
            );
            $key = $binding->wireKey();

            if (isset($keys[$key]) && $keys[$key] !== $view) {
                throw ClientKeyRepeated::inDomain($owner->key, 'renderer', $key);
            }

            $keys[$key] = $view;
            $bindings[$class] = $binding;
        }

        return new self($bindings);
    }

    /** @param class-string<Component> $class */
    public function wireKey(string $class): string
    {
        $view = new ReflectionClass($class)->getReflectionConstant('RENDERER');
        assert($view !== false);
        $binding = $this->bindings[$class]
            ?? $this->bindings[$view->getDeclaringClass()->getName()]
            ?? throw InvalidSurfacePolicy::at($class, 'Register the renderer binding.');

        return $binding->wireKey();
    }
}
