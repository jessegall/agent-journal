<?php

declare(strict_types=1);

namespace Tests\Support\Parallel;

use Illuminate\Testing\ParallelRunner;
use ParaTest\Options;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Laravel's parallel runner, which gives each process its own database, over the crash tolerant ParaTest runner.
 * The test scripts name it with --runner.
 */
final class CrashTolerantParallelRunner extends ParallelRunner
{
    /**
     * @param  Options  $options
     * @param  OutputInterface  $output
     */
    public function __construct($options, OutputInterface $output)
    {
        self::resolveRunnerUsing(
            static fn (Options $options, OutputInterface $output) => new CrashTolerantRunner($options, $output),
        );

        parent::__construct($options, $output);
    }
}
