<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Http\Pages\AppContext\Contracts\ShellDataProvider;

/**
 * The shell props each booted domain adds to every page, by class.
 */
final class ShellPropsRegistry
{
    /**
     * @var list<class-string<ShellDataProvider>>
     */
    private array $sources = [];

    /**
     * @param  class-string<ShellDataProvider>  $source
     */
    public function add(string $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<class-string<ShellDataProvider>>
     */
    public function sources(): array
    {
        return $this->sources;
    }
}
