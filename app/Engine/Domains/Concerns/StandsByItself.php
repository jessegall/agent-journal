<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\NavigationEntry;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationRows;
use App\Engine\Options\Option;
use Override;

/**
 * An entry of the side navigation that holds no others: it is its own only member.
 *
 * @phpstan-require-implements NavigationEntry
 */
trait StandsByItself
{
    /**
     * {@inheritDoc}
     *
     * @return list<NavigationItem|NavigationRows>
     */
    #[Override]
    public function members(): array
    {
        return [$this];
    }

    /**
     * {@inheritDoc}
     *
     * @param  list<string>  $keys
     * @return Option<self>
     */
    #[Override]
    public function without(array $keys): Option
    {
        return Option::when(! in_array($this->key(), $keys, true), fn (): self => $this);
    }
}
