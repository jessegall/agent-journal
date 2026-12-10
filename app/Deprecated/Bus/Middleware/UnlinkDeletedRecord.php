<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandNesting;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Bus\EventUnit;
use App\Deprecated\Bus\Support\LinkRemoval;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated
 */
final readonly class UnlinkDeletedRecord implements CommandMiddleware
{
    public function __construct(
        private CommandNesting $nesting,
        private ActiveEventUnitRegistry $units,
        private ConnectionInterface $database,
        private RecordRegistry $records,
        private LinkRemoval $links,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $unit = $this->units->activeFor($this->database)->getOrElse(null);

        if ($this->hasNoOuterEventUnit($unit)) {
            return $next($call);
        }

        $previous = $unit->deletedRecords();
        $reply = $next($call);
        $deleted = array_diff_key($unit->deletedRecords(), $previous);
        $this->unlink($deleted);

        return $reply;
    }

    /** @param  array<string, Model>  $deleted */
    private function unlink(array $deleted): void
    {
        $types = $this->records->types();
        $linkable = array_filter($deleted, fn (Model $record) => in_array($record->getMorphClass(), $types, true));
        $this->links->forgetModels(array_values($linkable));
    }

    /** @phpstan-assert-if-false !=null $unit */
    private function hasNoOuterEventUnit(EventUnit|null $unit = null): bool
    {
        return $unit === null || $this->nesting->isNested();
    }
}
