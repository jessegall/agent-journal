<?php

declare(strict_types=1);

namespace App\Http\Home;

use App\Http\Pages\Home\Contracts\HomeSource;
use Illuminate\Contracts\Container\Container;

/**
 * The registered Home sources, made once for the request that reads them.
 *
 * @deprecated
 */
final class HomeSourceList
{
    /**
     * @var list<HomeSource>|null
     */
    private array|null $made = null;

    public function __construct(
        private readonly HomeSourceRegistry $registry,
        private readonly Container $container,
    ) {}

    /**
     * @return list<HomeSource>
     */
    public function all(): array
    {
        return $this->made ??= array_map($this->make(...), $this->registry->sources());
    }

    /**
     * @param  class-string<HomeSource>  $source
     */
    private function make(string $source): HomeSource
    {
        return $this->container->make($source);
    }
}
