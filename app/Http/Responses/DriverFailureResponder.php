<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Database\LostConnectionDetector;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The one line a driver reads when a request of its agent failed, in place of the trace a browser shows in development.
 */
final readonly class DriverFailureResponder
{
    public function __construct(private LostConnectionDetector $connections, private ExceptionHandler $failures) {}

    /**
     * The line, for a failure of the journal itself behind the token of a driver; none for any other request, and for an
     * answer such as a missing page.
     *
     * @param  Throwable  $failure
     * @param  Request  $request
     * @return Option<Response>
     */
    public function responseTo(Throwable $failure, Request $request): Option
    {
        if ($request->bearerToken() === null || ! $this->failures->shouldReport($failure)) {
            return new None();
        }

        $isAway = $this->connections->causedByLostConnection($failure);
        $line = $isAway ? __('core.http.driver_failure.journal_away') : __('core.http.driver_failure.journal_failed');
        $status = $isAway ? Response::HTTP_SERVICE_UNAVAILABLE : Response::HTTP_INTERNAL_SERVER_ERROR;

        return new Some(new Response($line, $status, ['Content-Type' => 'text/plain']));
    }
}
