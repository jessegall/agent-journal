<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use Domain\Scripts\Attributes\BindsRecord;
use Domain\Scripts\Contracts\ScriptBinding;

/**
 * The kinds of record scripts can belong to that the running domains add, and which of them an actor has.
 */
final readonly class ScriptBindingRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * Every record an actor has whose scripts run for it, written type:id.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function recordsOf(Actor $actor): array
    {
        $records = [];

        foreach ($this->journal->extensions()->implementing(ScriptBinding::class)->make() as $binding) {
            foreach ($binding->recordsOf($actor) as $record) {
                $records[] = $record->toText();
            }
        }

        return $records;
    }

    /**
     * Whether an enabled domain registers the kind of the record.
     */
    public function isRegistered(RecordReference $record): bool
    {
        $names = $this->journal->extensions()->implementing(ScriptBinding::class)->names();

        return array_any($names, static fn (string $binding): bool => $record->isOf(BindsRecord::of($binding)->record));
    }
}
