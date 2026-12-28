<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Container\Container;
use Laravel\Mcp\Server\Tool;

/**
 * Holds how each tool of the journal stands in the list an agent reads at its start, as working that out for all of them
 * takes longer than most calls. The classes change only with an update, which starts new workers.
 */
final class ListedToolRegistry
{
    /**
     * @var array<class-string<Tool>, array<string, mixed>>
     */
    private array $listed = [];

    /**
     * How the tool is listed for whoever acts; none for one that decides that this actor does not get it.
     *
     * @param  class-string<Tool>  $class
     * @param  Container  $container  of the request
     * @return Option<array<string, mixed>>
     */
    public function listedAs(string $class, Container $container): Option
    {
        if (method_exists($class, 'shouldRegister') && ! $container->make($class)->eligibleForRegistration()) {
            return new None();
        }

        return new Some($this->listed[$class] ??= $container->make($class)->toArray());
    }
}
