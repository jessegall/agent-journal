<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\None;
use Closure;

/**
 * An agent that replies to one prompt and is gone: it has no name, tools, instructions or history.
 */
interface DisposableAgent
{
    /**
     * The reply to the prompt, in the shape of the reply class; what the fallback gives when no account gives a valid
     * one, which is nothing by itself.
     *
     * @template TReply of Reply
     * @template TFallback of Reply|None = None
     *
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @param  Closure(): TFallback  $fallback
     * @return TReply|TFallback
     */
    public function ask(string $prompt, string $reply, Closure $fallback = None::create(...)): Reply|None;
}
