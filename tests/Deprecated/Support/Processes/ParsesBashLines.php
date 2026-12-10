<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Processes;

use App\Deprecated\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Syntax\TreeParser;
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
        $container->instance(PipelineRunnerContract::class, new PipelineRunner(new CachedReflectorFactory(), []));
        $container->bind(ReflectorFactory::class, CachedReflectorFactory::class);
        $container->instance(ContainerContract::class, $container);

        return $container->make(TreeParser::class)->parse($line, ShellDialect::Bash);
    }
}
