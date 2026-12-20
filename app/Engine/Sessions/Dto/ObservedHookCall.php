<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;

/**
 * A hook call of a run with the response the states gave it, and whether it is about a tool whose input must never be
 * kept, such as one that carries a credential.
 */
final class ObservedHookCall extends JournalDto
{
    public function __construct(
        public readonly HookCall $call,
        public readonly HookResponse $response,
        public readonly bool $isSensitive = false,
    ) {}

    /**
     * Whether the program stopped and the journal let it.
     */
    public function isAcceptedStop(): bool
    {
        return $this->call->isOf(HookType::StopRequested) && $this->response->refusal()->isEmpty();
    }

    /**
     * What the program sent with the call, as it may be kept: nothing for a sensitive call.
     *
     * @return array<string, mixed>
     */
    public function keptPayload(): array
    {
        if ($this->isSensitive) {
            return [];
        }

        return $this->call->payload;
    }

    /**
     * The few words that say what the call does, as they may be kept: none for a sensitive call.
     *
     * @return Option<string>
     */
    public function keptDetail(): Option
    {
        if ($this->isSensitive) {
            return None::create();
        }

        return $this->call->toolSummary;
    }

    /**
     * The text the tool gave back, as it may be kept: none for a sensitive call.
     *
     * @return Option<string>
     */
    public function keptResponse(): Option
    {
        if ($this->isSensitive) {
            return None::create();
        }

        return $this->call->responseText();
    }

    /**
     * Why the states refused the call, as it may be kept: none for a sensitive call.
     *
     * @return Option<string>
     */
    public function keptRefusal(): Option
    {
        if ($this->isSensitive) {
            return None::create();
        }

        return $this->response->refusal();
    }
}
