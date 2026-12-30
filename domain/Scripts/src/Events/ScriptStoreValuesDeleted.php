<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * Several values a script kept were cleared at once.
 */
final readonly class ScriptStoreValuesDeleted implements ScriptStoreEvent
{
    /**
     * @param  string  $scriptId
     * @param  list<string>  $actorIds  who the values were kept for; none for those the script kept for everybody
     */
    public function __construct(public string $scriptId, public array $actorIds) {}
}
