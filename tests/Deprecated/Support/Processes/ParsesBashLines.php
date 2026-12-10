<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Bus\Pipelines\Support\PipelineRunner;
use App\Processes\Dtos\ShellTree;
use App\Processes\Enums\ShellDialect;
use App\Support\Reflection\CatalogueReflectorFactory;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Syntax\TreeParser;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;

/**
 * Parses a bash line with a parser built in a bare container, for unit tests that boot no application.
 */
trait ParsesBashLines
{
    private function parse(string $line): ShellTree
    {
        $container = new Container();
        $container->instance(PipelineRunnerContract::class, new PipelineRunner(new CatalogueReflectorFactory(), []));
        $container->bind(ReflectorFactory::class, CatalogueReflectorFactory::class);
        $container->instance(ContainerContract::class, $container);

        return $container->make(TreeParser::class)->parse($line, ShellDialect::Bash);
    }
}
