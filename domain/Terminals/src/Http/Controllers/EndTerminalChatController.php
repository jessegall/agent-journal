<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Http\Requests\TerminalEndRequest;
use Domain\Terminals\Support\TerminalRunEnder;
use Illuminate\Http\Response;

/**
 * Ends the run of a terminal chat when its driver closes: the run the token was made for and no other, also when it
 * already ended.
 */
final readonly class EndTerminalChatController
{
    /**
     * How much of the reason a child agent stopped is passed on.
     */
    private const int FAILURE_LENGTH = 1000;

    public function __construct(private TerminalRunEnder $runs) {}

    /**
     * No content once the run has ended; an unknown token is refused.
     */
    public function __invoke(TerminalEndRequest $request): Response
    {
        $failure = $request->string('failure')->limit(self::FAILURE_LENGTH)->toString();
        $token = (string) $request->bearerToken();
        $isEnded = $this->runs->end($token, $failure, $request->stoppedProcessIds());

        $request->restartFailure()->forAll(
            $this->runs->recordFailedRestart($token, ?),
        );

        return new Response(status: $isEnded ? Response::HTTP_NO_CONTENT : Response::HTTP_UNAUTHORIZED);
    }
}
