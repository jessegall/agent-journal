<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dtos;

use Illuminate\Support\Str;

/**
 * A stage of a setup: the route it starts at, and the routes of the pages that belong to it.
 */
final readonly class SetupStage
{
    private function __construct(
        public string $startRoute,
        private string $pageRoutes,
    ) {}

    /**
     * A stage of one page.
     */
    public static function at(string $route): self
    {
        return new self($route, $route);
    }

    /**
     * A stage of every page whose route fits the pattern, which starts at another route when it is opened again.
     */
    public static function ofPages(string $pageRoutes, string $startRoute): self
    {
        return new self($startRoute, $pageRoutes);
    }

    /**
     * Whether the page at the route belongs to the stage.
     */
    public function hasPage(string $route): bool
    {
        return Str::is($this->pageRoutes, $route);
    }
}
