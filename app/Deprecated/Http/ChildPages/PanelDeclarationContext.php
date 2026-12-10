<?php

declare(strict_types=1);

namespace App\Deprecated\Http\ChildPages;

use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * The context factories of the panel whose props are being declared now, so a selected prop reads with the panel's own
 * validated input instead of the page's; it holds only the factories, never a value read from them.
 *
 * @deprecated
 */
#[Scoped]
final class PanelDeclarationContext
{
    /**
     * @var list<Closure>
     */
    private array $factories = [];

    /**
     * Declares props while this factory makes their context.
     *
     * @template T
     *
     * @param  Closure(): T  $declare
     * @return T
     */
    public function within(Closure $factory, Closure $declare): mixed
    {
        $this->factories[] = $factory;

        try {
            return $declare();
        } finally {
            array_pop($this->factories);
        }
    }

    /**
     * The factory of the panel being declared; none outside a panel's declaration.
     */
    public function current(): Closure|null
    {
        return $this->factories[array_key_last($this->factories)] ?? null;
    }
}
