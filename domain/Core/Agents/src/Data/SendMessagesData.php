<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * One message for several agents: those that are named, or every child agent of the sender that is at work.
 */
final class SendMessagesData extends CommandData
{
    /**
     * @param  string  $body
     * @param  list<string>  $to  the agents that get it
     * @param  bool  $includesChildren  whether the child agents of the sender that are at work get it
     * @param  bool  $requestsAnswer  whether the sender needs an answer of each
     * @param  string|Optional  $requestKey  the same for a repeated call, which then writes nothing twice
     */
    public function __construct(
        #[Filled, Max(CreateMessageData::BODY_LENGTH_LIMIT)]
        public readonly string $body,
        public readonly array $to = [],
        #[MapInputName('subagents')]
        public readonly bool $includesChildren = false,
        public readonly bool $requestsAnswer = false,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $requestKey = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $body
     * @param  list<string>  $to
     * @param  bool  $includesChildren
     * @param  bool  $requestsAnswer
     * @param  string|Optional  $requestKey
     * @return static
     */
    public static function new(
        string $body,
        array $to = [],
        bool $includesChildren = false,
        bool $requestsAnswer = false,
        string|Optional $requestKey = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * How the message goes to the agent: under a key of its own when the request has one, so a repeated call writes it
     * once.
     */
    public function copyFor(Agent $agent): MessageCopy
    {
        if ($this->requestKey instanceof Optional) {
            return new MessageCopy(requestsAnswer: $this->requestsAnswer);
        }

        $key = hash('sha256', "{$this->requestKey}:{$agent->id}");

        return MessageCopy::keyed($key, 0, $this->requestsAnswer);
    }
}
