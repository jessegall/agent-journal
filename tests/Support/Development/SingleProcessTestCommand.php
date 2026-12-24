<?php

declare(strict_types=1);

namespace Tests\Support\Development;

use Illuminate\Support\Arr;
use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand;
use Override;

/**
 * Runs `artisan test --parallel` in one process unless it names a number: agents share the machine with the tests.
 */
final class SingleProcessTestCommand extends TestCommand
{
    /**
     * {@inheritDoc}
     *
     * @param  array<string>  $options
     * @return array<string>
     */
    #[Override]
    protected function paratestArguments($options): array
    {
        $namesProcesses = Arr::some($options, static fn (string $option): bool => str_starts_with($option, '--processes'));

        return parent::paratestArguments($namesProcesses ? $options : ['--processes=1', ...$options]);
    }
}
