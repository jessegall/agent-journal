<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Records\RecordReference;
use Domain\Scripts\Contracts\ScriptBinding;

/**
 * The kinds of record scripts can belong to that the running domains add, and which of them an actor has.
 */
final readonly class ScriptBindingRegistry
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * Every record an actor has whose scripts run for it, written type:id.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function recordsOf(Actor $actor): array
    {
        $records = [];

        foreach ($this->bindings() as $binding) {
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
        return array_any(
            $this->bindings(),
            static fn (ScriptBinding $binding): bool => $record->isOf($binding->record()),
        );
    }

    /**
     * The kinds of record of the enabled domains.
     *
     * @return list<ScriptBinding>
     */
    private function bindings(): array
    {
        return $this->domains->extensionsOf(ScriptBinding::class);
    }
}
