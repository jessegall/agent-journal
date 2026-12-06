<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records belong to an agent: it keeps those of one agent with the model's own predicate.
 */
interface AgentSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToAgent(JournalBuilder $query, string $agentId): void;
}
