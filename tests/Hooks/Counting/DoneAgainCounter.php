<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use WeakMap;

/**
 * Counts the commands the bus does again, as another changed the same meanwhile, with the statement it refused.
 */
final class DoneAgainCounter
{
    /**
     * The group with how often each command was done again.
     */
    public const string COMMANDS = 'commands done again';

    /**
     * The group with the statement on which the database refused each of them.
     */
    public const string STATEMENTS = 'commands done again, on what';

    /**
     * The method of the bus that does a command in its transaction, once or more, as every version names it.
     */
    private const string RUNS_COMMAND = 'runInTransaction';

    /**
     * The commands whose transaction began before, for as long as they are there.
     *
     * @var WeakMap<Command<*>, true>
     */
    private WeakMap $begunCommands;

    /**
     * The statement that was sent and not answered yet, which is the refused one once a command is done again; none
     * between statements, as when the commit is refused.
     *
     * @var Option<string>
     */
    private Option $openStatement;

    public function __construct(private readonly WorkCounts $counts, private readonly DatabaseManager $databases)
    {
        $this->begunCommands = new WeakMap();
        $this->openStatement = new None();
    }

    /**
     * Follows the statements and transactions of every connection.
     */
    public function follow(Dispatcher $events): void
    {
        array_map($this->followStatements(...), $this->databases->getConnections());

        $events->listen(
            ConnectionEstablished::class,
            fn (ConnectionEstablished $made) => $this->followStatements($made->connection),
        );

        $events->listen(TransactionBeginning::class, $this->countAgain(...));

        $events->listen(QueryExecuted::class, function (): void {
            $this->openStatement = new None();
        });
    }

    /**
     * Keeps each statement of the connection from the moment it is sent until it is answered.
     */
    private function followStatements(Connection $connection): void
    {
        $connection->beforeExecuting(function (string $sql): void {
            $this->openStatement = new Some($sql);
        });
    }

    /**
     * Counts the command whose transaction begins once more.
     */
    private function countAgain(TransactionBeginning $begun): void
    {
        $isOfBus = $begun->connectionName === $this->databases->getDefaultConnection();

        if (! $isOfBus || $begun->connection->transactionLevel() > 1) {
            return;
        }

        $refused = $this->openStatement->map(static fn (string $sql): string => implode(' ', WorkCounts::partsOf($sql)));

        $this->openStatement = new None();

        foreach (self::runningCommand() as $command) {
            if (isset($this->begunCommands[$command])) {
                $name = class_basename($command);

                $this->counts->count(self::COMMANDS, $name);
                $this->counts->sort(self::STATEMENTS, "{$name}, at {$refused->getOrElse('the commit')}");
            }

            $this->begunCommands[$command] = true;
        }
    }

    /**
     * The command whose transaction this is; none for a transaction outside the bus.
     *
     * @return Option<Command<*>>
     */
    private static function runningCommand(): Option
    {
        foreach (debug_backtrace(0) as $frame) {
            if (($frame['class'] ?? '') === CommandBus::class && $frame['function'] === self::RUNS_COMMAND) {
                return new Some($frame['args'][0]);
            }
        }

        return new None();
    }
}
