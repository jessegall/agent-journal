<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

/** An installed destination for asking an agent for help in an inbox. 
 * @deprecated
 */
interface ProblemHandoff
{
    /**
     * Whether a problem can be handed over to an inbox where an agent can take it.
     */
    public function isAvailable(): bool;

    /**
     * Refuses a handover when no inbox here can take a problem.
     */
    public function assertAvailable(): void;

    /**
     * The address where a member of the inbox the problem was handed to sees it.
     */
    public function authorizedUrl(string $inboxId): string;

    /**
     * The address of the inbox the problem was handed to, for a caller that knows it is a member: the handoff that
     * opened the inbox with it.
     */
    public function urlOf(string $inboxId): string;
}
