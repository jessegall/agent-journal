<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use PDO;

final class RoutineFork
{
    private const array TABLES = [
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    public function __construct(private readonly PDO $database) {}

    public function copy(ForkBranch $branch): void
    {
        $schema = $branch->value;
        $this->database->exec("CREATE SCHEMA {$schema}");

        foreach (self::TABLES as $table) {
            $this->database->exec("CREATE TABLE {$schema}.{$table} (LIKE public.{$table} INCLUDING ALL)");
            $this->database->exec("INSERT INTO {$schema}.{$table} SELECT * FROM public.{$table}");
        }
    }

    public function enter(ForkBranch $branch): void
    {
        $schema = $branch->value;
        $this->database->exec("SET search_path TO {$schema}, public");
    }

    public function leave(): void
    {
        $this->database->exec('SET search_path TO public');
    }

    public function remove(ForkBranch $branch): void
    {
        $schema = $branch->value;
        $this->database->exec("DROP SCHEMA IF EXISTS {$schema} CASCADE");
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function capture(): array
    {
        $snapshot = [];

        foreach (self::TABLES as $table) {
            $records = $this->database->query("SELECT * FROM {$table}");

            if ($records === false) {
                throw RoutineForkFailed::cannotRead($table);
            }

            $fields = $records->fetchAll(PDO::FETCH_ASSOC);
            $snapshot[$table] = array_values($fields);
        }

        return $snapshot;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $prefix
     * @return array<string, array<string, array<string, mixed>>>
     */
    public function comparison(array $prefix): array
    {
        $fork = $this->capture();
        $identifiers = $this->identifiers($fork, $prefix);
        $comparison = [];

        foreach ($fork as $table => $records) {
            $comparison[$table] = $this->normalised($records, $identifiers);
        }

        return $comparison;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $snapshot
     * @param  array<string, list<array<string, mixed>>>  $prefix
     * @return array<string, string>
     */
    private function identifiers(array $snapshot, array $prefix): array
    {
        $original = [];

        foreach ($prefix as $records) {
            foreach ($records as $record) {
                $original[(string) $record['id']] = true;
            }
        }

        $names = [];

        foreach ($snapshot['routine_updates'] as $update) {
            $id = (string) $update['id'];

            if (! isset($original[$id])) {
                $names[$id] = 'update:'.$update['message_key'];
            }
        }

        foreach ($snapshot['workflow_history'] as $entry) {
            $id = (string) $entry['id'];

            if (! isset($original[$id])) {
                $stream = strtr((string) $entry['stream'], $names);
                $names[$id] = $stream.':'.$entry['position'];
            }
        }

        return $this->identifyAttemptsAndReceipts($snapshot, $original, $names);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $snapshot
     * @param  array<string, bool>  $original
     * @param  array<string, string>  $names
     * @return array<string, string>
     */
    private function identifyAttemptsAndReceipts(array $snapshot, array $original, array $names): array
    {
        $identifiers = $names;

        foreach (['routine_attempts', 'routine_command_receipts'] as $table) {
            foreach ($snapshot[$table] as $record) {
                $id = (string) $record['id'];

                if (! isset($original[$id])) {
                    $entry = strtr((string) $record['entry_id'], $identifiers);
                    $generation = $record['generation'] ?? '';
                    $identifiers[$id] = $table.':'.$entry.':'.$record['direction'].':'.$generation;
                }
            }
        }

        return $identifiers;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, string>  $identifiers
     * @return array<string, array<string, mixed>>
     */
    private function normalised(array $records, array $identifiers): array
    {
        $normalised = [];

        foreach ($records as $record) {
            if (array_key_exists('updated_at', $record)) {
                unset($record['updated_at']);
            }

            $fields = array_map(
                static fn (mixed $value): mixed => is_string($value) ? strtr($value, $identifiers) : $value,
                $record,
            );

            $normalised[(string) $fields['id']] = $fields;
        }

        ksort($normalised);

        return $normalised;
    }
}
