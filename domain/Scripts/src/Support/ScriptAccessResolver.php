<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use Domain\Scripts\Dto\ScriptAccess;
use PhpOption\Option;

/**
 * What a change of a script needs to know about its writer, with whether the writer may change it read from the script
 * binding registry.
 */
final readonly class ScriptAccessResolver
{
    public function __construct(private ScriptBindingRegistry $bindings) {}

    /**
     * The writer's access to a script of the record; anybody may change a script of everybody, and nobody one of a record
     * no enabled domain registers.
     *
     * @param  Actor  $actor
     * @param  Option<RecordReference>  $binding  the record the script belongs to; none for a script of everybody
     * @param  Option<string>  $seenSource  the saved text the writer started from; none for a change nobody typed
     * @return ScriptAccess
     */
    public function accessOf(Actor $actor, Option $binding, Option $seenSource): ScriptAccess
    {
        $isEditAllowed = $binding->map(fn (RecordReference $record): bool => $this->bindings->canEdit($actor, $record));

        return ScriptAccess::from([
            'seenSource' => $seenSource,
            'isEditAllowed' => $isEditAllowed->getOrElse(true),
        ]);
    }
}
