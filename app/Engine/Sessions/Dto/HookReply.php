<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;

/**
 * What a hook call was answered: the response of the states, and the reply the hook script of its provider plays.
 */
final readonly class HookReply
{
    /**
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @param  array{stdout?: string, stderr?: string, exitCode: int}  $reply
     */
    public function __construct(public HookCall $call, public HookResponse $response, public array $reply) {}

    /**
     * The response in the words of the provider.
     */
    public static function of(ProviderHookProtocol $hooks, HookCall $call, HookResponse $response): self
    {
        return new self($call, $response, $hooks->replyOf($call, $response));
    }

    /**
     * The text the driver reads; none when it is given nothing.
     *
     * @return Option<string>
     */
    public function text(): Option
    {
        return Option::fromValue($this->reply['stdout'] ?? null);
    }

    /**
     * Whether it answers a call that came in before, or refuses it: neither begins anything.
     */
    public function isRepeatedOrRefused(): bool
    {
        return $this->response->isRepeated || $this->response->decision->isRefusal();
    }
}
