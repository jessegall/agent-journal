<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Http\Pages\Page;
use App\Navigation\Declarations\DomainClient;
use App\Reflection\Contracts\ReflectorFactory;
use App\Support\ClientDeclarations;
use App\Support\DeclaredType;
use App\Web\Creation\Exceptions\InvalidSurface;

final class DeclaredSurfaceCheck
{
    public function __construct(
        private readonly PageFactory $pages,
        private readonly ReflectorFactory $reflectors,
    ) {}

    public function registerDeclarations(ClientDeclarations $declarations): void
    {
        foreach ($declarations->pages() as $page) {
            if ($page->surface !== null) {
                $this->registerPage($page->owner, $page->key, $page->surface);
            }
        }
    }

    public function registerPage(DomainClient $owner, string $key, SurfaceDefinition $page): void
    {
        $this->assertProduct($owner, $key, $page);
        $this->assertBuilder($key, $page, $this->pages);
        $this->pages->register($page->type, $page->builder);
    }

    private function assertProduct(DomainClient $owner, string $key, SurfaceDefinition $surface): void
    {
        if (! $owner->owns($surface->type) || ! $owner->owns($surface->builder)) {
            throw InvalidSurface::unowned($key, $surface->type, $surface->builder);
        }

        if ($this->pages->hasBuilderFor($surface->type)) {
            throw InvalidSurface::repeatedType($key, $surface->type);
        }
    }

    private function assertBuilder(string $key, SurfaceDefinition $surface, PageFactory $factory): void
    {
        $builder = $this->reflectors->find($surface->builder)->getOrCall(
            static fn () => throw InvalidSurface::builder($key, $surface->builder, $surface->type),
        );

        $hasForeignParent = $builder->parent()->isDefined() && ! $builder->isSubclassOf(Page::class);

        if (! $builder->isFinal() || $hasForeignParent || ! $factory->supports($surface->builder, $surface->type)) {
            throw InvalidSurface::builder($key, $surface->builder, $surface->type);
        }

        $return = $builder->method('build')->returnType()->filter(
            static fn (DeclaredType $type): bool => ! $type->allowsNull && $type->isNamedAs($surface->type),
        );

        if ($return->isEmpty()) {
            throw InvalidSurface::builder($key, $surface->builder, $surface->type);
        }
    }
}
