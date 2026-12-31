<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Console;

use App\Engine\Dispatching\JournalEngine;
use App\Engine\Dispatching\RegisterDispatchers;
use Illuminate\Console\Command;
use Override;

/**
 * Runs the engine until it is stopped.
 */
final class EngineRunner extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:engine';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.dispatching.console.engine_runner.description'));
    }

    /**
     * Registers the dispatchers and runs the engine.
     */
    public function handle(JournalEngine $engine, RegisterDispatchers $dispatchers): int
    {
        $this->trap([SIGTERM, SIGINT], $engine->stop(...));

        $dispatchers->register($engine);

        $this->info(__('core.engine.dispatching.console.engine_runner.started'));

        $engine->run();

        return self::SUCCESS;
    }
}
