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
    /**
     * The most characters of a tool's answer that are kept with the call; a file that was read can be megabytes.
     */
    public const int KEPT_RESPONSE_CHARACTERS_LIMIT = 16_000;

    /**
     * The field of a hook that holds what the tool gave back.
     */
    private const string TOOL_RESPONSE = 'tool_response';

    /**
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @param  bool  $isSensitive
     * @param  bool  $wasStopped  whether someone had asked the run to stop when the call came
     */
    public function __construct(
        public readonly HookCall $call,
        public readonly HookResponse $response,
        public readonly bool $isSensitive = false,
        public readonly bool $wasStopped = false,
    ) {}

    /**
     * The same call of a run that was to stop, or was not, before it came.
     */
    public function ofRunThat(bool $wasStopped): self
    {
        return clone ($this, ['wasStopped' => $wasStopped]);
    }

    /**
     * Whether the driver stopped and the journal let it.
     */
    public function isAcceptedStop(): bool
    {
        return $this->call->isOf(HookType::StopRequested) && $this->response->refusal()->isEmpty();
    }

    /**
     * Whether a turn runs after the call: it is a prompt, or a stop the journal refused.
     */
    public function opensTurn(): bool
    {
        $isStop = $this->call->isOf(HookType::StopRequested);

        return $this->call->isOf(HookType::PromptSubmitted) || ($isStop && ! $this->isAcceptedStop());
    }

    /**
     * Whether no turn of the driver runs after the call.
     */
    public function endsTurn(): bool
    {
        return $this->isAcceptedStop() || $this->call->isOf(HookType::SessionEnded);
    }

    /**
     * What the driver sent with the call, as it may be kept: nothing for a sensitive call, and a long answer of its tool
     * as the start of its text.
     *
     * @return array<string, mixed>
     */
    public function keptPayload(): array
    {
        if ($this->isSensitive) {
            return [];
        }

        $payload = $this->call->payload;
        $response = $payload[self::TOOL_RESPONSE] ?? null;

        if ($response !== null && strlen((string) json_encode($response)) > self::KEPT_RESPONSE_CHARACTERS_LIMIT) {
            $text = $this->call->responseText()->getOrElse('');

            $payload[self::TOOL_RESPONSE] = mb_substr($text, 0, self::KEPT_RESPONSE_CHARACTERS_LIMIT);
        }

        return $payload;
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
     * What the driver asks its user with the call, as it may be kept: none for a sensitive call.
     *
     * @return Option<string>
     */
    public function keptQuestion(): Option
    {
        if ($this->isSensitive) {
            return None::create();
        }

        return $this->call->question;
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
