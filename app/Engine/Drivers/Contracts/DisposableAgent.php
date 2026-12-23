<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent that replies to one prompt and is gone: it has no name, tools, instructions or history.
 */
interface DisposableAgent
{
    /**
     * The reply to the prompt, in the shape of the reply class; none when no account gives a valid one. A question with
     * a key is never paid for twice: asked again after it may have had its answer, it gives none.
     *
     * @template TReply of Reply
     *
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @param  Option<string>  $requestKey  the name of the question, the same each time it is asked
     * @return Option<TReply>
     */
    public function ask(string $prompt, string $reply, Option $requestKey = new None()): Option;
}
