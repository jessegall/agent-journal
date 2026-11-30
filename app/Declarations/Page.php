<?php

declare(strict_types=1);

namespace App\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Navigation\Declarations\Loader;
use App\Navigation\Enums\Icon;
use App\Web\Creation\Buildable;
use App\Web\Declarations\Slot;
use Closure;

/**
 * A page a domain owns, keyed within its domain: where it lives under the domain's prefix, the controller that
 * renders it, and the slots, actions and loaders it offers. Each change returns a new page.
 */
final class Page
{
    /** @use Buildable<PageFields> */
    use Buildable;

    protected const string FIELDS = PageFields::class;

    /**
     * @param  class-string|array{class-string, string}  $controller  the controller, or the controller and its method,
     *                                                                that renders the page's page object
     * @param  list<Slot>  $slots
     * @param  list<ActionRoute>  $actions
     * @param  list<Loader>  $loaders
     * @param  list<string>  $windowFields
     * @param  class-string<VisibilityCheck>|null  $visibility  null when everyone signed in sees the page
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly Icon $icon,
        public readonly string $path,
        public readonly string|array $controller,
        public readonly array $slots = [],
        public readonly array $actions = [],
        public readonly array $loaders = [],
        public readonly string|null $visibility = null,
        public readonly array $windowFields = [],
    ) {}

    /**
     * The path relative to the domain's prefix, with {name} route parameters; a page that names none is the prefix itself.
     */
    public function at(string $path): self
    {
        return clone ($this, ['path' => $path]);
    }

    /**
     * The places on the page where sections of any domain may show, added in the scope.
     *
     * @param  Closure(PageSlots): mixed  $scope
     */
    public function slots(Closure $scope): self
    {
        $slots = new PageSlots();
        $scope($slots);

        return clone ($this, ['slots' => $slots->slots()]);
    }

    public function withWindowFields(string ...$fields): self
    {
        return clone ($this, ['windowFields' => array_values($fields)]);
    }

    /**
     * The actions the page offers, added in the scope.
     *
     * @param  Closure(PageActions): mixed  $scope
     */
    public function actions(Closure $scope): self
    {
        $actions = new PageActions();
        $scope($actions);

        return clone ($this, ['actions' => $actions->routes()]);
    }

    /**
     * The reads the page offers beside its own result, each guarded by the page's visibility as its actions are,
     * added in the scope.
     *
     * @param  Closure(PageLoaders): mixed  $scope
     */
    public function loaders(Closure $scope): self
    {
        $loaders = new PageLoaders();
        $scope($loaders);

        return clone ($this, ['loaders' => $loaders->loaders()]);
    }

    /**
     * @param  class-string<VisibilityCheck>  $check
     */
    public function visibleWhen(string $check): self
    {
        return clone ($this, ['visibility' => $check]);
    }
}
