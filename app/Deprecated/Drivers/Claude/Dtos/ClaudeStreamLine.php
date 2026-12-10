<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;
use App\Deprecated\Drivers\Claude\Dtos\ClaudeControlReply;
use App\Deprecated\Drivers\Claude\Dtos\ClaudeStreamEvent;

/**
 * One line Claude Code writes in stream-json mode, with only the fields the journal reads.
 *
 * @deprecated
 */
final class ClaudeStreamLine extends Dto
{
    public function __construct(
        public readonly string $type,
        public readonly string|null $subtype = null,
        #[MapInputName('isReplay')]
        public readonly bool $isReplay = false,
        #[MapInputName('is_error')]
        public readonly bool $isError = false,
        public readonly string|null $result = null,
        public readonly ClaudeControlReply|null $response = null,
        public readonly ClaudeStreamEvent|Optional $event = new Optional(),
    ) {}

    /**
     * The thinking text the line streams, when it streams displayable thinking.
     *
     * @return Option<string>
     */
    public function thinkingText(): Option
    {
        $event = $this->event instanceof ClaudeStreamEvent ? $this->event : null;

        return Option::fromValue($event)->flatMap(static fn (ClaudeStreamEvent $found) => $found->thinkingText());
    }

    /**
     * Whether the line replays a prompt the journal wrote, which says Claude Code took it.
     */
    public function isPromptReplay(): bool
    {
        return $this->type === 'user' && $this->isReplay;
    }

    /**
     * Whether the line is the result that ends a turn.
     */
    public function isResult(): bool
    {
        return $this->type === 'result';
    }

    /**
     * Whether the line is a result that ends its turn with an answer.
     */
    public function isSuccess(): bool
    {
        return $this->isResult() && $this->subtype === 'success' && ! $this->isError;
    }

    /**
     * Whether the line is the successful reply to the control request.
     */
    public function isSuccessOf(string $requestId): bool
    {
        return $this->type === 'control_response' && $this->response?->isSuccessOf($requestId) === true;
    }
}
