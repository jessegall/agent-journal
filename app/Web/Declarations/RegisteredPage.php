<?php

declare(strict_types=1);

namespace App\Web\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Declarations\ActionRoute;
use App\Declarations\Page;
use App\Declarations\RoutePath;
use App\Navigation\Declarations\DomainClient;

/**
 * A checked page of an installed domain: its full key, which is also its route name, its URI under the domain's
 * prefix, its controller and the checks that guard it.
 */
final readonly class RegisteredPage
{
    /**
     * Web's Home, served at / under the route name home.
     */
    public const string HOME = 'web.home';

    /**
     * @param  list<class-string<VisibilityCheck>>  $checks
     */
    private function __construct(
        public DomainClient $owner,
        public Page $page,
        public string $key,
        public RoutePath $path,
        public string $uri,
        private array $checks,
    ) {}

    public static function of(DomainClient $owner, Page $page): self
    {
        $key = $owner->fullKey('page', $page->key);
        $path = RoutePath::of($key, $page->path);

        if ($page->visibility !== null) {
            $owner->assertImplements($key, $page->visibility, VisibilityCheck::class);
        }

        $checks = $page->visibility === null ? [] : [$page->visibility];

        return new self(
            owner: $owner,
            page: $page,
            key: $key,
            path: $path,
            uri: $owner->uri($path),
            checks: $checks,
        );
    }

    /**
     * @return list<ActionRoute>
     */
    public function declaredActions(): array
    {
        return $this->page->actions;
    }

    /**
     * The checks an actor must pass to see this page, in the order they run.
     *
     * @return list<class-string<VisibilityCheck>>
     */
    public function visibilityChecks(): array
    {
        return $this->checks;
    }

    public function isHome(): bool
    {
        return $this->key === self::HOME;
    }

    /**
     * The route name the page is served under: Home's is home, every other page's its full key.
     */
    public function routeName(): string
    {
        if ($this->isHome()) {
            return 'home';
        }

        return $this->key;
    }

    /**
     * The address the page is served at: Home at /, every other page under its domain's prefix.
     */
    public function address(): string
    {
        if ($this->isHome()) {
            return '/';
        }

        return $this->uri;
    }
}
