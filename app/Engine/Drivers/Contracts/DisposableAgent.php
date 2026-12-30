<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * An agent that replies to one prompt and is gone: it has no name, tools, instructions or history.
 */
interface DisposableAgent
{
    /**
     * The reply to the prompt, in the shape of the reply class; none when no account gives a valid one. A question with
     * a key is never paid for twice: asked again after it may have had its answer, it gives none. The accounts are
     * those the named user may use, their own first; without a user, those every user may use.
     *
     * @template TReply of Reply
     *
     * @param  string  $prompt
     * @param  class-string<TReply>  $reply
     * @param  Option<string>  $requestKey  the name of the question, the same each time it is asked
     * @param  Option<string>  $userId  the actor id of the user who asks
     * @return Option<TReply>
     *
     * @throws DisposableAgentRefused when no account that may be used can answer
     */
    public function ask(
        string $prompt,
        string $reply,
        Option $requestKey = new None(),
        Option $userId = new None(),
    ): Option;
}
