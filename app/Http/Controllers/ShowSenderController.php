<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SenderRequest;
use App\Http\Support\SenderReader;
use Illuminate\Http\Response;

/**
 * Answers the front door whether the journal knows who sends a large form or file, before it takes the body.
 */
final readonly class ShowSenderController
{
    public function __construct(private SenderReader $senders) {}

    /**
     * An empty answer, good for a sender the journal knows.
     */
    public function __invoke(SenderRequest $request): Response
    {
        $isKnown = $this->senders->isKnown($request);

        $status = $isKnown ? Response::HTTP_NO_CONTENT : Response::HTTP_UNAUTHORIZED;

        return new Response(status: $status);
    }
}
