<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use App\Deprecated\Http\Pages\AppContext\Contracts\SharedPageDataProvider;

/**
 * The shell props each booted domain adds to every page, by class.
 *
 * @deprecated
 */
final class ShellPropsRegistry
{
    /**
     * @var list<class-string<SharedPageDataProvider>>
     */
    private array $sources = [];

    /**
     * @param  class-string<SharedPageDataProvider>  $source
     */
    public function add(string $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<class-string<SharedPageDataProvider>>
     */
    public function sources(): array
    {
        return $this->sources;
    }
}
