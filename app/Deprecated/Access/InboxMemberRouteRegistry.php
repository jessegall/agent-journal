<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Inboxes\Contracts\InboxMemberRouteRegistry as InboxMemberRoutesContract;

/**
 * The route name prefixes opened to inbox members, as the parts that own those routes added them.
 *
 * @deprecated
 */
final class InboxMemberRouteRegistry implements InboxMemberRoutesContract
{
    /**
     * @var list<string>
     */
    private array $namePrefixes = [];

    /**
     * @var array<string, true>
     */
    private array $exactNames = [];

    public function open(string $namePrefix): void
    {
        $this->namePrefixes[] = $namePrefix;
    }

    public function openExact(string $name): void
    {
        $this->exactNames[$name] = true;
    }

    public function admits(string $routeName): bool
    {
        if ($this->isExactRoute($routeName)) {
            return true;
        }

        return array_any($this->namePrefixes, fn (string $prefix) => str_starts_with($routeName, $prefix));
    }

    private function isExactRoute(string $routeName): bool
    {
        return isset($this->exactNames[$routeName]);
    }
}
