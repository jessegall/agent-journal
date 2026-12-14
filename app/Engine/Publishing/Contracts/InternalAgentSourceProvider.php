<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * A domain that has agents the journal uses for itself.
 */
interface InternalAgentSourceProvider
{
    /**
     * The domain's sources of such agents.
     *
     * @return list<class-string<InternalAgentSource>>
     */
    public function internalAgentSources(): array;
}
