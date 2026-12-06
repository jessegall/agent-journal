<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Http\Pages\AppContext\Contracts\ShellPropProvider;

/**
 * The shell props each booted domain adds to every page, by class.
 */
final class ShellPropsRegistry
{
    /**
     * @var list<class-string<ShellPropProvider>>
     */
    private array $sources = [];

    /**
     * @param  class-string<ShellPropProvider>  $source
     */
    public function add(string $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<class-string<ShellPropProvider>>
     */
    public function sources(): array
    {
        return $this->sources;
    }
}
