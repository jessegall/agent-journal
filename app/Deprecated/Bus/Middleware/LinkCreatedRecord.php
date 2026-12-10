<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandNesting;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\EventUnit;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Records\RecordPairLinkResolver;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated
 */
final readonly class LinkCreatedRecord implements CommandMiddleware
{
    public function __construct(
        private CommandNesting $nesting,
        private ActiveEventUnitRegistry $units,
        private ConnectionInterface $database,
        private RecordRegistry $records,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $unit = $this->units->activeFor($this->database)->getOrElse(null);

        if ($this->hasNoOuterEventUnit($unit)) {
            return $next($call);
        }

        $previous = $unit->createdRecords();
        $reply = $next($call);
        $created = array_diff_key($unit->createdRecords(), $previous);
        $this->link($created);

        return $reply;
    }

    /** @param array<string, Model> $created */
    private function link(array $created): void
    {
        $types = $this->records->types();
        $records = array_filter($created, fn (Model $record) => in_array($record->getMorphClass(), $types, true));

        if ($this->hasTooFewRecords($records)) {
            return;
        }

        $linked = $this->linkedPairs($records);

        foreach (array_keys($records) as $first) {
            $source = $records[$first];
            unset($records[$first]);

            foreach ($records as $second => $target) {
                if (isset($linked[$first][$second])) {
                    continue;
                }

                if (Link::canLink($source, $target)) {
                    Link::createForModels($source, $target);
                }
            }
        }
    }

    /**
     * @param  array<string, Model>  $records
     * @return array<string, array<string, true>>
     */
    private function linkedPairs(array $records): array
    {
        $reader = RecordPairLinkResolver::forModels($records);
        $linked = [];

        foreach ($reader->resolve() as $link) {
            $source = $link->source_type.':'.$link->source_id;
            $target = $link->target_type.':'.$link->target_id;
            $linked[$source][$target] = true;
            $linked[$target][$source] = true;
        }

        return $linked;
    }

    /** @param  array<array-key, mixed>  $records */
    private function hasTooFewRecords(array $records): bool
    {
        return count($records) < 2;
    }

    /** @phpstan-assert-if-false !=null $unit */
    private function hasNoOuterEventUnit(EventUnit|null $unit = null): bool
    {
        return $unit === null || $this->nesting->isNested();
    }
}
