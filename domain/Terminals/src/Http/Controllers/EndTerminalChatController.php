<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Requests\TerminalEndRequest;
use Domain\Terminals\Support\TerminalAccountChange;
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

    public function __construct(private TerminalRunEnder $runs, private TerminalAccountChange $changes) {}

    /**
     * No content once the run has ended; an unknown token is refused. A terminal that did not start on the account chosen
     * for its agent gets a code to start again on the one before it.
     */
    public function __invoke(TerminalEndRequest $request): Response
    {
        $failure = $request->string('failure')->limit(self::FAILURE_LENGTH)->toString();
        $token = (string) $request->bearerToken();

        $isEnded = $this->runs->end(
            $token,
            $failure,
            $request->stoppedProcessIds(),
            Option::fromValue($request->usageReport()),
            Option::fromValue($request->refusedAccountId()),
        );

        if ($isEnded && $request->hasNoRoom()) {
            $this->runs->tellOfNoRoom($token, $failure);
        }

        foreach ($this->changes->undoFor($token, $failure) as $code) {
            return new Response(status: Response::HTTP_NO_CONTENT, headers: [
                WaiterHeader::ChangeAccount->value => $code,
            ]);
        }

        $status = $isEnded ? Response::HTTP_NO_CONTENT : Response::HTTP_UNAUTHORIZED;

        return new Response(status: $status);
    }
}
