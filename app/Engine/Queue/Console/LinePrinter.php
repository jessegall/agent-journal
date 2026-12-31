<?php

declare(strict_types=1);

namespace App\Engine\Queue\Console;

use App\Engine\Queue\Enums\WorkerLine;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;
use Override;
use Symfony\Component\Console\Input\InputArgument;

/**
 * Prints what the program that watches lines has to know, as JSON: the queues and the
 * workers of each line, and the Redis they are on.
 */
final class LinePrinter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $name = 'journal:print-line';

    /**
     * Names the command with its text and the lines it takes.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setHidden();
        $this->setDescription(__('core.engine.queue.console.line_printer.description'));

        $this->addArgument(
            'lines',
            InputArgument::REQUIRED | InputArgument::IS_ARRAY,
            __('core.engine.queue.console.line_printer.lines'),
        );
    }

    /**
     * Prints the values of the lines, which are all on the Redis of the first.
     *
     * @param  array<string, mixed>  $redis
     * @param  array<string, array<string, mixed>>  $connections
     * @return int
     */
    public function handle(
        #[Config('database.redis')]
        array $redis,
        #[Config('queue.connections')]
        array $connections,
    ): int {
        $lines = array_map(WorkerLine::from(...), $this->argument('lines'));
        $server = $redis[$connections[$lines[0]->value]['connection']];

        $this->output->writeln(json_encode([
            'lines' => array_map(self::valuesOf(...), $lines),
            'host' => $server['host'],
            'port' => (int) $server['port'],
            'username' => (string) $server['username'],
            'password' => (string) $server['password'],
            'database' => (int) $server['database'],
            'prefix' => (string) $redis['options']['prefix'],
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    /**
     * What the program has to know of one line.
     *
     * @param  WorkerLine  $line
     * @return array{queues: list<string>, workers: int, command: list<string>}
     */
    private static function valuesOf(WorkerLine $line): array
    {
        return [
            'queues' => $line->queues(),
            'workers' => $line->workerLimit(),
            'command' => $line->workerCommand(),
        ];
    }
}
