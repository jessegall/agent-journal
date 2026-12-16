<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ScriptBinding;
use App\Engine\Domains\Contracts\ScriptBindingProvider;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Records\RecordReference;
use Illuminate\Contracts\Container\Container;

/**
 * The kinds of record scripts can belong to that the enabled domains add: which records an actor has, and who may
 * change the scripts of one.
 */
final readonly class ScriptBindingRegistry
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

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
                $records[] = "{$record->type}:{$record->id}";
            }
        }

        return $records;
    }

    /**
     * Whether an enabled domain registers the kind of the record.
     */
    public function isRegistered(RecordReference $record): bool
    {
        $type = $record->type;

        return array_any($this->bindings(), static fn (ScriptBinding $found): bool => $found->recordType() === $type);
    }

    /**
     * The kinds of record of the enabled domains.
     *
     * @return list<ScriptBinding>
     */
    private function bindings(): array
    {
        $classes = $this->domains->classesOf(
            ScriptBindingProvider::class,
            static fn (ScriptBindingProvider $domain): array => $domain->scriptBindings(),
        );

        return array_map(fn (string $class): ScriptBinding => $this->container->make($class), $classes);
    }
}
