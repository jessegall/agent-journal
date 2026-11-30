<?php

declare(strict_types=1);

namespace App\Actors;

use App\Support\ActorReference;

/**
 * An attention request and its source, such as a receipt, hook, navigation operation or event dispatch.
 * Its type and id derive a stable turn request key for each actor.
 */
final readonly class AttentionOrigin
{
    public const string MESSAGE = 'message';

    public const string SEATING = 'seating';

    public const string AGENT_MESSAGE = 'agent_message';

    public const string NAVIGATION = 'navigation';

    public const string ASK = 'ask';

    public const string ASK_REPLY = 'ask_reply';

    public const string GUIDANCE = 'guidance';

    public const string SESSION_PROCESS = 'session_process';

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
     * A navigation request in one of its rounds: each round asks the one who answers it for a turn, once. The host's raise that opened it
     * has no bus receipt; its operation key stands in for one.
     */
    public static function navigation(string $requestId, int $round, string $raiseKey): self
    {
        return new self(self::NAVIGATION, "{$requestId}:{$round}", $raiseKey);
    }

    public static function ask(string $askId, int $version): self
    {
        return new self(self::ASK, "{$askId}:{$version}", $askId);
    }

    public static function askReply(string $askId): self
    {
        return new self(self::ASK_REPLY, $askId, $askId);
    }

    /**
     * A runtime's new process that came up idle while the agent holds text it was not shown: the same report
     * sent twice asks for the same turn request.
     */
    public static function sessionProcess(string $runtimeId, int $generation): self
    {
        return new self(self::SESSION_PROCESS, "{$runtimeId}:{$generation}", $runtimeId);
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
