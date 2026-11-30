<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Declarations\SlotContext;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentTree;
use App\Http\Components\Page\Page;
use App\Support\RecordIdentity;
use App\Support\Reflector;
use App\Support\Registry;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\Contracts\PageBuilder;
use App\Web\Creation\Contracts\WindowBuilder;
use App\Web\Creation\Exceptions\InvalidBuilder;
use App\Web\Creation\Exceptions\MissingBuilder;
use App\Web\Values\WindowInstance;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Spatie\LaravelData\Data;

/** @template TBuilder of PageBuilder|WindowBuilder|ContextPageBuilder|ContextWindowBuilder */
abstract class SurfaceFactory
{
    private const array ROLES = [
        PageBuilder::class,
        WindowBuilder::class,
        ContextPageBuilder::class,
        ContextWindowBuilder::class,
    ];

    /** @var Registry<class-string<TBuilder>> */
    private readonly Registry $builders;

    /**
     * @param class-string<TBuilder> $contract
     * @param class-string<TBuilder> $contextContract
     */
    protected function __construct(
        private readonly string $surface,
        private readonly string $contract,
        private readonly string $contextContract,
    ) {
        $this->builders = Registry::once(
            static fn (string $type) => MissingBuilder::forType($surface, $type),
            static fn (string $type) => InvalidBuilder::duplicate($surface, $type),
        );
    }

    /** Associates one concrete result with its builder for subsequent visits. */
    public function register(string $type, string $builder): void
    {
        if (! $this->isConcreteData($type) || ! $this->supports($builder, $type)) {
            throw InvalidBuilder::registration($this->surface, $type, $builder);
        }

        $this->builders->put($type, $builder);
    }

    /** @return class-string<TBuilder> */
    public function builderFor(string $type): string
    {
        return $this->builders->get($type);
    }

    /** Whether the declaration already has a builder for this exact type. */
    public function hasBuilderFor(string $type): bool
    {
        return $this->builders->has($type);
    }

    /**
     * @template TProduct of Data
     *
     * @param  class-string<TProduct>  $type
     * @return TProduct
     */
    public function create(
        string $type,
        Request $visit,
        WindowInstance|null $window = null,
        SlotContext|null $slot = null,
        RecordIdentity|null $inspector = null,
    ): Data {
        // The factory lives as long as the application; a builder is made in the container of the request it serves, so
        // it reads that request's actor and scoped services, never those of the application's first container.
        $container = Container::getInstance();
        $builder = $container->make($this->builderFor($type));
        $product = match (true) {
            $builder instanceof ContextPageBuilder, $builder instanceof ContextWindowBuilder => $builder->build(
                $container->make(SurfaceContexts::class)->forVisit($visit, $window, $slot, $inspector),
            ),
            default => $builder->build($visit),
        };

        if ($product::class !== $type) {
            throw InvalidBuilder::result($builder::class, $product::class, $type);
        }

        if ($product instanceof Component) {
            $container->make(ComponentTree::class)->assertValid($product);
        }

        /** @var TProduct $product */
        return $product;
    }

    private function isConcreteData(string $type): bool
    {
        $product = Reflector::find($type)->getOrElse(null);

        return $product !== null && $product->isSubclassOf(Data::class) && ! $product->isAbstract();
    }

    /** @phpstan-assert-if-true class-string<TBuilder> $builder */
    final public function supports(string $builder, string $product): bool
    {
        $class = Reflector::find($builder)->getOrElse(null);

        if ($class === null || ! $class->isInstantiable()) {
            return false;
        }

        $roles = array_values(array_filter(self::ROLES, $class->implements(...)));

        return match ($roles) {
            [$this->contract] => ! is_subclass_of($product, Component::class),
            [$this->contextContract] => $this->contextContract !== ContextPageBuilder::class
                || is_subclass_of($product, Page::class),
            default => false,
        };
    }
}
