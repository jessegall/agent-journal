<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models\Support;

use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * The user of the database for the program that answers the hooks around tools (rust/hooks). It reads and writes only what
 * those answers need.
 */
final readonly class HookDatabaseUser
{
    /**
     * What the name of the user ends with, after that of the database.
     */
    private const string NAME_SUFFIX = '_hooks';

    /**
     * What stands before the key of the journal in the text the password is made from.
     */
    private const string PASSWORD_PREFIX = 'hooks-database:';

    /**
     * What it may do with each table: whole, or with only some of its columns.
     */
    private const array GRANTS = [
        'driver_runs' => ['select (id, actor_id, working_folder, is_ended, token_hash, reused_token_hash, created_at)'],
        'tool_cards' => ['select (actor_id, card, is_stale)'],
        'hook_events' => ['select (id, actor_id, attempts)', 'insert'],
        'sequence hook_events_id_seq' => ['usage'],
        'hook_receipts' => ['select (run_id, request_key, digest, response)', 'insert'],
        'hook_settings' => ['select'],
    ];

    /**
     * What it may do in the database of the commands.
     */
    private const array SHELL_GRANTS = ['shell_dynamic_learned_classifications' => ['select (shape, actions)']];

    public function __construct(
        private DatabaseManager $database,
        #[Config('app.key')]
        private string $key,
        #[Config('journal.shell.connection')]
        private string $shellConnection,
    ) {}

    /**
     * Creates the user when it is missing, gives it the password of today, and lets it do what stands above and no more.
     */
    public function renew(): void
    {
        $journal = $this->database->connection();
        $shell = $this->database->connection($this->shellConnection);
        $name = $journal->getDatabaseName().self::NAME_SUFFIX;

        $this->create($journal, $name);

        // Both can be one database, so all is taken before anything is given.
        self::revoke($journal, $name);
        self::revoke($shell, $name);
        self::grant($journal, $name, self::GRANTS);
        self::grant($shell, $name, self::SHELL_GRANTS);
    }

    /**
     * Creates the user when it is missing, and gives it the password of today.
     */
    private function create(Connection $connection, string $user): void
    {
        $secret = self::PASSWORD_PREFIX.$this->key;

        $password = $connection->escape(hash('sha256', $secret));

        if ($connection->selectOne('select 1 as found from pg_roles where rolname = ?', [$user]) === null) {
            $connection->statement("create role \"{$user}\"");
        }

        $connection->statement(
            "alter role \"{$user}\" with login nosuperuser nocreatedb nocreaterole noreplication password {$password}",
        );
    }

    /**
     * Takes every right in the database from the user.
     *
     * @param  Connection  $connection
     * @param  string  $user
     */
    private static function revoke(Connection $connection, string $user): void
    {
        $connection->statement("revoke all on all tables in schema public from \"{$user}\"");
        $connection->statement("revoke all on all sequences in schema public from \"{$user}\"");
        $connection->statement("grant usage on schema public to \"{$user}\"");
    }

    /**
     * Gives the user these rights in the database.
     *
     * @param  Connection  $connection
     * @param  string  $user
     * @param  array<string, list<string>>  $grants
     */
    private static function grant(Connection $connection, string $user, array $grants): void
    {
        foreach ($grants as $target => $rights) {
            foreach ($rights as $right) {
                $connection->statement("grant {$right} on {$target} to \"{$user}\"");
            }
        }
    }
}
