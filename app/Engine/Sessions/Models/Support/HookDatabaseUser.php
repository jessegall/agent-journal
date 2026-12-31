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
        'driver_runs' => [
            'select (id, actor_id, working_folder, is_ended, is_guarded, token_hash, reused_token_hash, created_at)',
        ],
        'tool_cards' => ['select (actor_id, card, is_stale)'],
        'hook_events' => ['select (id, actor_id, attempts)', 'insert'],
        'sequence hook_events_id_seq' => ['usage'],
        'hook_receipts' => ['select (run_id, request_key, digest, response)', 'insert'],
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
     * Lets the user do what stands above and no more. Where the journal may make users, it creates a missing one and gives
     * it the password of today; in a cluster that is done beforehand (installer/helm/journal/files/provision.sql).
     */
    public function renew(): void
    {
        $journal = $this->database->connection();
        $shell = $this->database->connection($this->shellConnection);
        $name = $journal->getDatabaseName().self::NAME_SUFFIX;

        if (self::canCreateUsers($journal)) {
            $this->create($journal, $name);
        }

        self::allowInBoth($journal, $shell, $name);
    }

    /**
     * Gives the user its rights in both databases, which can be one and the same.
     *
     * @param  Connection  $journal
     * @param  Connection  $shell
     * @param  string  $user
     */
    private static function allowInBoth(Connection $journal, Connection $shell, string $user): void
    {
        if ($shell->getDatabaseName() === $journal->getDatabaseName()) {
            self::allowOnly($journal, $user, [...self::GRANTS, ...self::SHELL_GRANTS]);

            return;
        }

        self::allowOnly($shell, $user, self::SHELL_GRANTS);
        self::allowOnly($journal, $user, self::GRANTS);
    }

    /**
     * Whether the journal works as a user of the database that can make others.
     */
    private static function canCreateUsers(Connection $connection): bool
    {
        return (bool) $connection->scalar('select rolsuper or rolcreaterole from pg_roles where rolname = current_user');
    }

    /**
     * Creates the user when it is missing, and gives it the password of today. A tool waits for its answer, so what it
     * writes waits for no disk.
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

        $connection->statement("alter role \"{$user}\" set synchronous_commit to off");
    }

    /**
     * Gives the user these rights in the database and no other, in one go, so it never stands without them.
     *
     * @param  Connection  $connection
     * @param  string  $user
     * @param  array<string, list<string>>  $grants
     */
    private static function allowOnly(Connection $connection, string $user, array $grants): void
    {
        $connection->transaction(static function () use ($connection, $user, $grants): void {
            self::revoke($connection, $user);

            self::grant($connection, $user, $grants);
        });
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
