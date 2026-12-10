<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use App\Deprecated\Drivers\Codex\Dtos\CodexBody;
use App\Deprecated\Drivers\Codex\Dtos\CodexError;

/**
 * One JSON-RPC line the Codex app server writes, with only the fields the journal reads: a response to a request the
 * journal wrote, or a notification.
 *
 * @deprecated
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
        public readonly string|null $id = null,
        public readonly string|null $method = null,
        public readonly CodexBody|null $result = null,
        #[MapInputName('params')]
        public readonly CodexBody|null $parameters = null,
        public readonly CodexError|null $error = null,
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
     * The reason Codex gave when it refused the request.
     *
     * @return Option<string>
     */
    public function refusalOf(string $requestId): Option
    {
        $error = $this->id === $requestId ? $this->error : null;

        return Option::fromValue($error?->message);
    }

    /**
     * The turn a notification says ended.
     *
     * @return Option<CodexTurn>
     */
    public function endedTurn(): Option
    {
        $parameters = $this->method === self::TURN_ENDED ? $this->parameters : null;
        $body = Option::fromValue($parameters);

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
        $body = Option::fromValue($parameters);

        return $body->flatMap(self::deltaOf(...))->filter(self::isText(...));
    }

    /**
     * The body of the response to the request.
     *
     * @return Option<CodexBody>
     */
    private function responseTo(string $requestId): Option
    {
        $result = $this->id === $requestId ? $this->result : null;

        return Option::fromValue($result);
    }

    /**
     * @return Option<string>
     */
    private static function deltaOf(CodexBody $body): Option
    {
        return Option::fromValue($body->delta);
    }

    private static function isText(string $text): bool
    {
        return $text !== '';
    }
}
