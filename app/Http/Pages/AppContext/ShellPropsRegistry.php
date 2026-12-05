<?php

declare(strict_types=1);

namespace App\Http\Pages\AppContext;

use App\Http\Pages\AppContext\Contracts\ShellProps;

/**
 * The shell props each booted domain adds to every page, by class.
 */
final class ShellPropsRegistry
{
    /**
     * @var list<class-string<ShellProps>>
     */
    private array $sources = [];

    /**
     * @param  class-string<ShellProps>  $source
     */
    public function add(string $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * @return list<class-string<ShellProps>>
     */
    public function sources(): array
    {
        return $this->sources;
    }
}
