<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Home;

use App\Deprecated\Http\Pages\Home\Contracts\HomeSource;

/**
 * The sources Home reads, in the order they were added: core adds its own, and each domain adds its source when it
 * boots.
 *
 * @deprecated
 */
final class HomeSourceRegistry
{
    /**
     * @var list<class-string<HomeSource>>
     */
    private array $sources = [];

    /**
     * @param  class-string<HomeSource>  $source
     */
    public function add(string $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<class-string<HomeSource>>
     */
    public function sources(): array
    {
        return $this->sources;
    }
}
