<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Actors\ActorReference;
/**
 * An attention request and its source, such as a receipt, hook, navigation operation or event dispatch.
 * Its type and id derive a stable turn request key for each actor.
 *
 * @deprecated
 */
final readonly class AttentionOrigin
{
    public const string MESSAGE = 'message';

    public const string SEATING = 'seating';

    public const string AGENT_MESSAGE = 'agent_message';

    public const string GUIDANCE = 'guidance';

    public const string OUTPUT = 'output';

    public function __construct(
        public string $type,
        public string $id,
        public string $sourceId,
    ) {}

    /**
     * A command that went on past its agent's wait under an output number ended, with this outcome.
     */
    public static function output(string $runId, string $attemptId): self
    {
        return new self(self::OUTPUT, $attemptId, $runId);
    }

    /**
     * A message sent into an inbox the agent is attached to.
     */
    public static function message(string $messageId): self
    {
        return new self(self::MESSAGE, $messageId, $messageId);
    }

    /**
     * The states' messages kept for an agent that went idle on the hook that sent them.
     */
    public static function agentMessages(string $hookId): self
    {
        return new self(self::AGENT_MESSAGE, $hookId, $hookId);
    }

    /**
     * Guidance a script handed the actor, named by what it is for.
     */
    public static function guidance(string $key): self
    {
        return new self(self::GUIDANCE, $key, $key);
    }

    public function keyFor(ActorReference $actor): string
    {
        return hash('sha256', "attention:{$this->type}:{$this->id}:{$actor->type}:{$actor->id}");
    }
}
