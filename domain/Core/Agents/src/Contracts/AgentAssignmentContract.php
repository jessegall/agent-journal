<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;

/**
 * The work a subagent was given, as other domains get it.
 */
interface AgentAssignmentContract extends ApiRecord
{
    /**
     * The actor of the subagent.
     */
    public string $childActorId { get; }

    /**
     * The inbox the subagent shares with the agent that gave it the work.
     */
    public string $inboxId { get; }

    /**
     * The digest of the work the request named, by which a repeated request differs from one for new work.
     */
    public string $inputDigest { get; }

    /**
     * Whose agent the subagent was started as; none for work from before the journal kept this.
     *
     * @var Option<string>
     */
    public Option $provider { get; }

    /**
     * The model the subagent was started on.
     *
     * @var Option<string>
     */
    public Option $model { get; }

    /**
     * The effort the subagent was started with.
     *
     * @var Option<string>
     */
    public Option $effort { get; }

    /**
     * Where the subagent was to work, such as in a copy of its own.
     *
     * @var Option<string>
     */
    public Option $workspaceMode { get; }
}
