<?php

declare(strict_types=1);

namespace App\Http\Pages\AppContext;

use App\Http\Pages\AppContext\Contracts\ShellProps;
use Illuminate\Contracts\Container\Container;

/**
 * The shell props of this request, made from each registered source.
 */
final readonly class ShellValueSources
{
    public function __construct(
        private ShellPropsRegistry $registry,
        private Container $container,
    ) {}

    /**
     * Every source's props, by name.
     *
     * @return array<string, mixed>
     */
    public function props(): array
    {
        $sources = array_map($this->make(...), $this->registry->sources());

        $props = array_map($this->propsOf(...), $sources);

        return array_merge([], ...$props);
    }

    /**
     * @param  class-string<ShellProps>  $source
     */
    private function make(string $source): ShellProps
    {
        return $this->container->make($source);
    }

    /**
     * @return array<string, mixed>
     */
    private function propsOf(ShellProps $source): array
    {
        return $source->props();
    }
}
