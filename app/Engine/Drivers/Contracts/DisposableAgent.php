<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\Option;

/**
 * An agent that replies to one prompt and is gone: it has no name, tools, instructions or history.
 */
interface DisposableAgent
{
    /**
     * The reply to the prompt, in the shape of the reply class; none when no account gives a valid one.
     *
     * @template TReply of Reply
     *
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @return Option<TReply>
     */
    public function ask(string $prompt, string $reply): Option;
}
