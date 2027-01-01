<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;

/**
 * The work a child agent was given, as other domains get it.
 */
interface AgentAssignmentContract extends ApiRecord
{
    /**
     * The actor of the child agent.
     */
    public string $childActorId { get; }

    /**
     * The inbox the child agent shares with the agent that gave it the work.
     */
    public string $inboxId { get; }

    /**
     * The message that holds the brief.
     */
    public string $messageId { get; }

    /**
     * The digest of the work the request named, by which a repeated request differs from one for new work.
     */
    public string $inputDigest { get; }

    /**
     * Whose agent the child agent was started as; none when that is not known.
     *
     * @var Option<string>
     */
    public Option $provider { get; }

    /**
     * The model the child agent was started on.
     *
     * @var Option<string>
     */
    public Option $model { get; }

    /**
     * The effort the child agent was started with.
     *
     * @var Option<string>
     */
    public Option $effort { get; }

    /**
     * Where the child agent was to work, such as in a copy of its own.
     *
     * @var Option<string>
     */
    public Option $workspaceMode { get; }

    /**
     * Why the child agent went to the machine it is on; none for one that was given no machine.
     *
     * @var Option<string>
     */
    public Option $placement { get; }
}
