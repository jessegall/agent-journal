<?php

declare(strict_types=1);

namespace App\Http\Components\Component;

use App\CorePages;
use App\Exceptions\ClientKeyRepeated;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Dialog\LayoutDialog;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Menu\LayoutMenu;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Notice\Notice;
use App\Http\Components\Page\RecipePage;
use App\Http\Components\Progress\LayoutProgress;
use App\Http\Components\Slot\SlotReference;
use App\Http\Components\Stack\Stack;
use App\Http\Components\Tabs\Tabs;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Declarations\DomainClient;
use App\Support\ClientDeclarations;
use App\Support\Reflector;
use App\Web\Creation\Exceptions\InvalidSurfacePolicy;
use Illuminate\Container\Container;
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
                LayoutBox::class,
                LayoutText::class,
                LayoutCollection::class,
                LayoutNotice::class,
                LayoutAction::class,
                LayoutField::class,
                LayoutForm::class,
                LayoutBody::class,
                LayoutMenu::class,
                LayoutProgress::class,
                LayoutDialog::class,
            ],
        );

        $classes = [];

        foreach ([
            $core,
            $guest,
            ...$owners,
        ] as $owner) {
            foreach ($owner->nativeParts as $part) {
                if (! Reflector::of($part)->isSubclassOf(Component::class)
                    || ! Reflector::of($part)->hasAttribute(NativeRenderer::class)) {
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
                if (! Reflector::of($type)->isSubclassOf(Component::class)) {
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
            $reflection = Reflector::of($class);

            if (! $owner->owns($class) || $reflection->isAbstract()) {
                throw InvalidSurfacePolicy::at($class, 'The declaring owner must register a concrete component.');
            }

            if (! $reflection->hasAttribute(TypeScript::class)) {
                throw InvalidSurfacePolicy::at($class, 'A component needs a generated browser type.');
            }

            $view = $reflection->constantDeclarer('RENDERER')
                ->getOrThrow(InvalidSurfacePolicy::at($class, 'A component declares its RENDERER.'));

            $viewOwner = $classes[$view] ?? throw InvalidSurfacePolicy::at($class, 'Register the renderer owner.');
            $path = $class::rendererPath();
            $native = Reflector::of($view)->hasAttribute(NativeRenderer::class);

            if ($native && ! $reflection->hasProperty('props')) {
                throw InvalidSurfacePolicy::at($class, 'A native renderer needs typed props.');
            }

            $binding = new RendererBinding(
                $viewOwner->key,
                $path,
                $viewOwner->rendererFile($path),
                $native,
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
        $view = Reflector::of($class)->constantDeclarer('RENDERER')
            ->getOrThrow(InvalidSurfacePolicy::at($class, 'A component declares its RENDERER.'));

        $binding = $this->bindings[$class]
            ?? $this->bindings[$view]
            ?? throw InvalidSurfacePolicy::at($class, 'Register the renderer binding.');

        return $binding->wireKey();
    }
}
