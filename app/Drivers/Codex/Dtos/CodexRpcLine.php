<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;

/**
 * One JSON-RPC line the Codex app server writes, with only the fields the journal reads: a response to a request the
 * journal wrote, or a notification.
 */
final class CodexRpcLine extends Dto
{
    /**
     * The notification that says a turn ended.
     */
    private const string TURN_ENDED = 'turn/completed';

    /**
     * The notification that streams a piece of a reasoning summary.
     */
    private const string SUMMARY_STREAMED = 'item/reasoning/summaryTextDelta';

    public function __construct(
        public readonly string|Optional $id,
        public readonly string|Optional $method,
        public readonly CodexBody|Optional $result,
        #[MapInputName('params')]
        public readonly CodexBody|Optional $parameters,
    ) {}

    /**
     * The thread a response to the request opened or resumed.
     *
     * @return Option<CodexThread>
     */
    public function threadOf(string $requestId): Option
    {
        return $this->responseTo($requestId)->flatMap(static fn (CodexBody $body) => $body->carriedThread());
    }

    /**
     * The turn a response to the request started.
     *
     * @return Option<CodexTurn>
     */
    public function turnOf(string $requestId): Option
    {
        return $this->responseTo($requestId)->flatMap(static fn (CodexBody $body) => $body->carriedTurn());
    }

    /**
     * The turn a notification says ended.
     *
     * @return Option<CodexTurn>
     */
    public function endedTurn(): Option
    {
        $parameters = $this->method === self::TURN_ENDED ? $this->parameters : null;
        $body = Option::fromValue($parameters)->filter(self::isBody(...));

        return $body->flatMap(static fn (CodexBody $found) => $found->carriedTurn());
    }

    /**
     * The reasoning summary text a notification streams; Codex's raw reasoning is never shown.
     *
     * @return Option<string>
     */
    public function summaryText(): Option
    {
        $parameters = $this->method === self::SUMMARY_STREAMED ? $this->parameters : null;
        $body = Option::fromValue($parameters)->filter(self::isBody(...));

        return $body->map(static fn (CodexBody $found) => $found->delta)->filter(self::isText(...));
    }

    /**
     * The body of the response to the request.
     *
     * @return Option<CodexBody>
     */
    private function responseTo(string $requestId): Option
    {
        $result = $this->id === $requestId ? $this->result : null;

        return Option::fromValue($result)->filter(self::isBody(...));
    }

    private static function isText(string|Optional $text): bool
    {
        return is_string($text) && $text !== '';
    }

    private static function isBody(CodexBody|Optional $body): bool
    {
        return $body instanceof CodexBody;
    }
}
