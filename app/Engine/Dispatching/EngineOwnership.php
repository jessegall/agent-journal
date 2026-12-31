<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Enums\EngineMode;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The right of one engine of the installation to publish. A newer one takes it by raising the generation, after which
 * the older one publishes nothing.
 */
final readonly class EngineOwnership
{
    /**
     * The seconds without progress after which another engine may take the right.
     */
    public const int LEASE_SECONDS = 15;

    public function __construct(private EngineConnection $connection) {}

    /**
     * Takes the right for the instance, revokes every offer nobody took, and makes the rows the dispatchers need.
     *
     * @param  EngineIdentity  $engine
     * @param  list<string>  $keys
     * @return int the generation
     */
    public function claim(EngineIdentity $engine, array $keys): int
    {
        $ids = array_map(static fn (): string => (string) Str::ulid(), $keys);

        $row = $this->connection->database()->selectOne(<<<'SQL'
            with owner as (
                insert into engine_owners (id, installation, instance, generation, mode, progressed_at)
                values (?, ?, ?, 1, ?, ?)
                on conflict (installation) do update
                    set instance = excluded.instance, generation = engine_owners.generation + 1,
                        mode = excluded.mode, progressed_at = excluded.progressed_at
                returning generation
            ), revoked as (
                update dispatcher_statuses
                   set outstanding = null, expires_at = null, revision = revision + 1
                 where installation = ? and outstanding is not null
            ), made as (
                insert into dispatcher_statuses (id, installation, key)
                select id, ?, key from unnest(?::text[], ?::text[]) as listed(id, key)
                on conflict (installation, key) do nothing
            )
            select generation, pg_notify('journal_ready', 'engine') from owner
            SQL, [
                (string) Str::ulid(),
                $engine->installation,
                $engine->instance,
                EngineMode::Running->value,
                self::timeOf(CarbonImmutable::now()),
                $engine->installation,
                $engine->installation,
                SqlArray::of($ids),
                SqlArray::of($keys),
            ]);

        return (int) $row->generation;
    }

    /**
     * Whether the right is free: its owner stopped, or showed no progress for the length of the lease.
     */
    public function isFree(EngineIdentity $engine): bool
    {
        $now = CarbonImmutable::now();

        $held = $this->connection->database()->selectOne(<<<'SQL'
            select 1 from engine_owners where installation = ? and mode = ? and progressed_at > ?
            SQL, [
                $engine->installation,
                EngineMode::Running->value,
                self::timeOf($now->subSeconds(self::LEASE_SECONDS)),
            ]);

        return Option::fromValue($held)->isEmpty();
    }

    /**
     * Says this engine stopped, unless another one has the right by now.
     */
    public function release(EngineIdentity $engine, int $generation): void
    {
        $this->connection->database()->update(<<<'SQL'
            update engine_owners set mode = ? where installation = ? and instance = ? and generation = ?
            SQL, [EngineMode::Stopped->value, $engine->installation, $engine->instance, $generation]);
    }

    /**
     * A time as the database reads it, to the microsecond.
     */
    public static function timeOf(CarbonImmutable $time): string
    {
        return $time->format('Y-m-d H:i:s.uP');
    }
}
